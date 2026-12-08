<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\ProviderTransactionStatus;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class RecoverUncertainPayment
{
    public function __construct(private readonly OutboxWriter $outbox, private readonly AuditLogger $audit) {}

    public function execute(int $attemptId, GatewayAccountContext $account, ProviderTransactionStatus $evidence, ?int $actorId = null): string
    {
        return DB::transaction(function () use ($attemptId, $account, $evidence, $actorId): string {
            $attempt = PaymentAttemptRecord::query()->whereKey($attemptId)->lockForUpdate()->firstOrFail();
            if ($attempt->payment_gateway_account_id !== $account->id || $attempt->product_id !== $account->productId) {
                throw new RuntimeException('Payment attempt does not belong to the selected merchant account and product.');
            }
            if (! in_array($attempt->status, ['initiated', 'pending', 'processing', 'unknown'], true)) {
                return 'already_finalized';
            }
            if (! $evidence->authoritative || $evidence->transactionId === null || $evidence->transactionId !== $attempt->provider_transaction_reference) {
                throw new RuntimeException('Only authoritative evidence for the recorded provider reference may recover a payment.');
            }
            if ($evidence->currency !== $attempt->currency_code || $evidence->amountMinor !== $attempt->money()->toMinorUnitsString()) {
                throw new RuntimeException('Provider evidence amount or currency does not match the local payment.');
            }
            $configured = $account->configuration['integration_ids'] ?? [];
            $configured = is_array($configured) ? array_merge(...array_map(static fn ($value): array => is_array($value) ? $value : [$value], $configured)) : [];
            if ($evidence->integrationId === null || ! in_array($evidence->integrationId, array_map('intval', $configured), true)) {
                throw new RuntimeException('Provider evidence belongs to a different merchant integration.');
            }

            $intent = PaymentIntentRecord::query()->whereKey($attempt->payment_intent_id)->lockForUpdate()->firstOrFail();
            if ($evidence->isSuccessful()) {
                if (in_array($intent->status, ['failed', 'cancelled', 'expired'], true)) {
                    throw new RuntimeException('A successful provider result conflicts with the finalized local payment.');
                }
                $this->transition($intent, PaymentIntentStatus::Succeeded, $evidence->transactionId, 'recovery');
                $attempt->forceFill(['status' => 'succeeded', 'completed_at' => now()])->save();
                $exists = DB::table('payment_transactions')->where('payment_gateway_account_id', $account->id)->where('provider_transaction_reference', $evidence->transactionId)->exists();
                if (! $exists) {
                    DB::table('payment_transactions')->insert([
                        'public_id' => (string) Str::ulid(), 'product_id' => $attempt->product_id, 'payment_intent_id' => $attempt->payment_intent_id,
                        'payment_attempt_id' => $attempt->getKey(), 'payment_gateway_account_id' => $account->id, 'transaction_type' => 'capture',
                        'amount' => $attempt->amount, 'currency_code' => $attempt->currency_code, 'provider_transaction_reference' => $evidence->transactionId,
                        'occurred_at' => now(), 'metadata' => json_encode(['source' => 'reconciliation', 'evidence' => $evidence->evidence], JSON_THROW_ON_ERROR), 'created_at' => now(),
                    ]);
                }
                $this->audit->record('payment.recovered', PaymentAttemptRecord::class, (string) $attempt->public_id, $attempt->product_id, ['provider_transaction_reference' => $evidence->transactionId], $actorId);

                return 'succeeded';
            }
            if ($evidence->isFailed()) {
                if ($intent->status === 'succeeded') {
                    throw new RuntimeException('A failed provider result conflicts with a recorded local success.');
                }
                $this->transition($intent, PaymentIntentStatus::Failed, $evidence->transactionId, 'recovery');
                $attempt->forceFill(['status' => 'failed', 'failure_code' => 'provider_declined', 'failure_message' => 'Recovered from authoritative provider inquiry', 'completed_at' => now()])->save();
                $this->audit->record('payment.recovery.failed', PaymentAttemptRecord::class, (string) $attempt->public_id, $attempt->product_id, ['provider_transaction_reference' => $evidence->transactionId], $actorId);

                return 'failed';
            }

            return 'manual_review';
        }, 3);
    }

    private function transition(PaymentIntentRecord $intent, PaymentIntentStatus $target, string $providerEventId, string $source): void
    {
        $current = PaymentIntentStatus::from($intent->status);
        $domain = new PaymentIntent(
            publicId: $intent->public_id, productId: $intent->product_id, sourceSubdomain: $intent->source_subdomain,
            externalReference: $intent->external_reference, money: $intent->money(), description: (string) ($intent->description ?? ''),
            metadata: $intent->metadata ?? [], expiresAt: $intent->expires_at?->toDateTimeImmutable(), status: $current,
        );
        if ($current === PaymentIntentStatus::Created && $target === PaymentIntentStatus::Succeeded) {
            $domain->transitionTo(PaymentIntentStatus::Processing);
            PaymentStatusHistoryRecord::query()->create(['product_id' => $intent->product_id, 'payment_intent_id' => $intent->getKey(), 'from_status' => 'created', 'to_status' => 'processing', 'source' => $source, 'provider_event_id' => $providerEventId, 'metadata' => [], 'created_at' => now()]);
        }
        $domain->transitionTo($target, true);
        $intent->forceFill(['status' => $target->value, 'succeeded_at' => $target === PaymentIntentStatus::Succeeded ? now() : $intent->succeeded_at, 'failed_at' => $target === PaymentIntentStatus::Failed ? now() : $intent->failed_at])->save();
        PaymentStatusHistoryRecord::query()->create(['product_id' => $intent->product_id, 'payment_intent_id' => $intent->getKey(), 'from_status' => $current->value, 'to_status' => $target->value, 'source' => $source, 'provider_event_id' => $providerEventId, 'metadata' => [], 'created_at' => now()]);
        $eventType = $target === PaymentIntentStatus::Succeeded ? 'payment_intent.succeeded' : 'payment_intent.failed';
        $this->outbox->record($intent->product_id, 'payment-intent:'.$intent->public_id.':recovered:'.$target->value.':'.$providerEventId, (string) $intent->public_id, $eventType, ['payment_intent_id' => $intent->public_id, 'status' => $target->value, 'source' => $source]);
    }
}
