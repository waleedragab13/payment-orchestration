<?php

namespace App\Modules\PaymentGateways\Application\UseCases;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\VerifiedPaymentWebhookData;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentWebhookEventRecord;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProcessVerifiedPaymentWebhook
{
    public function __construct(private readonly OutboxWriter $outbox) {}

    public function execute(PaymentWebhookEventRecord $event, GatewayAccountContext $account, VerifiedPaymentWebhookData $data): string
    {
        return DB::transaction(function () use ($event, $account, $data): string {
            $event = PaymentWebhookEventRecord::query()->whereKey($event->getKey())->lockForUpdate()->firstOrFail();
            if ($event->processing_status === 'processed') {
                return 'duplicate';
            }

            $attempt = PaymentAttemptRecord::query()
                ->where('payment_gateway_account_id', $account->id)
                ->where(function ($query) use ($data): void {
                    $query->when($data->attemptPublicId, fn ($query) => $query->orWhere('public_id', $data->attemptPublicId))
                        ->when($data->providerOrderId, fn ($query) => $query->orWhere('provider_order_id', $data->providerOrderId))
                        ->when($data->providerIntentionId, fn ($query) => $query->orWhere('provider_intention_id', $data->providerIntentionId))
                        ->when($data->transactionId !== '', fn ($query) => $query->orWhere('provider_transaction_reference', $data->transactionId));
                })
                ->lockForUpdate()
                ->first();

            if ($attempt === null) {
                $event->forceFill(['processing_status' => 'failed', 'last_error' => 'No local payment attempt matched this provider callback.', 'failed_at' => now(), 'processing_attempts' => $event->processing_attempts + 1])->save();

                return 'unmatched';
            }

            $intent = PaymentIntentRecord::query()->whereKey($attempt->payment_intent_id)->lockForUpdate()->firstOrFail();
            try {
                $this->validateEvidence($data, $attempt);
            } catch (\Throwable) {
                $event->forceFill(['processing_status' => 'failed', 'last_error' => 'Provider evidence mismatch.', 'failed_at' => now(), 'processing_attempts' => $event->processing_attempts + 1])->save();

                return 'invalid_evidence';
            }

            if ($data->transactionId !== '' && DB::table('payment_transactions')->where('payment_gateway_account_id', $account->id)->where('provider_transaction_reference', $data->transactionId)->exists()) {
                $event->forceFill(['processing_status' => 'processed', 'processed_at' => now(), 'processing_attempts' => $event->processing_attempts + 1])->save();

                return 'duplicate';
            }

            if ($data->status === 'pending') {
                $this->transitionIntent($intent, PaymentIntentStatus::Processing, $event, $data, false);
                $attempt->forceFill(['status' => 'processing'])->save();
            } elseif ($data->status === 'succeeded') {
                if (in_array($intent->status, ['succeeded', 'failed', 'cancelled', 'expired'], true)) {
                    $event->forceFill(['processing_status' => 'ignored', 'last_error' => 'Provider callback arrived after local finalization.', 'processed_at' => now(), 'processing_attempts' => $event->processing_attempts + 1])->save();

                    return 'ignored';
                }

                $this->transitionIntent($intent, PaymentIntentStatus::Succeeded, $event, $data, true);
                $attempt->forceFill(['status' => 'succeeded', 'provider_transaction_reference' => $data->transactionId !== '' ? $data->transactionId : $attempt->provider_transaction_reference, 'provider_order_id' => $data->providerOrderId ?? $attempt->provider_order_id, 'completed_at' => now()])->save();
                DB::table('payment_transactions')->insert([
                    'public_id' => (string) Str::ulid(),
                    'product_id' => $attempt->product_id,
                    'payment_intent_id' => $attempt->payment_intent_id,
                    'payment_attempt_id' => $attempt->getKey(),
                    'payment_gateway_account_id' => $account->id,
                    'transaction_type' => 'capture',
                    'amount' => $attempt->amount,
                    'currency_code' => $attempt->currency_code,
                    'provider_transaction_reference' => $data->transactionId !== '' ? $data->transactionId : $event->event_deduplication_key,
                    'occurred_at' => $this->occurredAt($data->occurredAt),
                    'metadata' => json_encode(['provider_event_id' => $event->provider_event_id, 'gateway' => $account->gatewayCode, 'evidence' => $data->safeEvidence], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            } else {
                if (in_array($intent->status, ['succeeded', 'cancelled', 'expired'], true)) {
                    $event->forceFill(['processing_status' => 'ignored', 'last_error' => 'Provider failure callback arrived after local finalization.', 'processed_at' => now(), 'processing_attempts' => $event->processing_attempts + 1])->save();

                    return 'ignored';
                }
                $this->transitionIntent($intent, PaymentIntentStatus::Failed, $event, $data, true);
                $attempt->forceFill(['status' => 'failed', 'provider_transaction_reference' => $data->transactionId !== '' ? $data->transactionId : $attempt->provider_transaction_reference, 'failure_code' => 'provider_declined', 'failure_message' => $data->failureMessage ?? 'Provider declined the payment', 'completed_at' => now()])->save();
            }

            $event->forceFill(['product_id' => $attempt->product_id, 'payment_intent_id' => $attempt->payment_intent_id, 'processing_status' => 'processed', 'processing_attempts' => $event->processing_attempts + 1, 'processed_at' => now(), 'last_error' => null])->save();

            return 'processed';
        }, 3);
    }

    private function validateEvidence(VerifiedPaymentWebhookData $data, PaymentAttemptRecord $attempt): void
    {
        if ($data->attemptPublicId !== null && $data->attemptPublicId !== (string) $attempt->public_id) {
            throw new \RuntimeException('Provider callback cart/order identity does not match the payment attempt.');
        }
        if ($data->providerOrderId !== null && $attempt->provider_order_id !== null && $data->providerOrderId !== (string) $attempt->provider_order_id) {
            throw new \RuntimeException('Provider callback order identity does not match the payment attempt.');
        }
        if ($data->currency !== $attempt->currency_code || $data->amountMinor !== $attempt->money()->toMinorUnitsString()) {
            throw new \RuntimeException('Provider callback amount or currency does not match the payment attempt.');
        }
    }

    private function transitionIntent(PaymentIntentRecord $intent, PaymentIntentStatus $target, PaymentWebhookEventRecord $event, VerifiedPaymentWebhookData $data, bool $trusted): void
    {
        $current = PaymentIntentStatus::from($intent->status);
        if ($current === $target) {
            return;
        }

        $domain = new PaymentIntent(publicId: $intent->public_id, productId: $intent->product_id, sourceSubdomain: $intent->source_subdomain, externalReference: $intent->external_reference, money: $intent->money(), description: (string) ($intent->description ?? ''), metadata: $intent->metadata ?? [], expiresAt: $intent->expires_at?->toDateTimeImmutable(), status: $current);
        if ($current === PaymentIntentStatus::Created && $target === PaymentIntentStatus::Succeeded) {
            $domain->transitionTo(PaymentIntentStatus::Processing);
            PaymentStatusHistoryRecord::query()->create(['product_id' => $intent->product_id, 'payment_intent_id' => $intent->getKey(), 'from_status' => 'created', 'to_status' => 'processing', 'source' => $data->source, 'provider_event_id' => $event->provider_event_id, 'metadata' => $data->safeEvidence, 'created_at' => now()]);
        }
        $domain->transitionTo($target, $trusted);
        $intent->forceFill(['status' => $target->value, 'succeeded_at' => $target === PaymentIntentStatus::Succeeded ? now() : $intent->succeeded_at, 'failed_at' => $target === PaymentIntentStatus::Failed ? now() : $intent->failed_at])->save();
        PaymentStatusHistoryRecord::query()->create(['product_id' => $intent->product_id, 'payment_intent_id' => $intent->getKey(), 'from_status' => $current->value, 'to_status' => $target->value, 'source' => $data->source, 'provider_event_id' => $event->provider_event_id, 'metadata' => $data->safeEvidence, 'created_at' => now()]);
        $eventType = $target === PaymentIntentStatus::Succeeded ? 'payment_intent.succeeded' : ($target === PaymentIntentStatus::Failed ? 'payment_intent.failed' : 'payment_intent.processing');
        $this->outbox->record($intent->product_id, 'payment-intent:'.$intent->public_id.':status:'.$target->value.':'.$event->event_deduplication_key, (string) $intent->public_id, $eventType, ['payment_intent_id' => $intent->public_id, 'status' => $target->value]);
    }

    private function occurredAt(?string $value): string
    {
        try {
            return CarbonImmutable::parse($value ?: now()->toISOString())->toDateTimeString();
        } catch (\Throwable) {
            return now()->toDateTimeString();
        }
    }
}
