<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Domain\Services\ProviderTransactionStatus;
use App\Modules\Payments\Domain\Services\ReconciliationClassifier;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\ReconciliationItemRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\ReconciliationRunRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RunReconciliation
{
    public function __construct(
        private readonly GatewayRegistry $gateways,
        private readonly ReconciliationClassifier $classifier,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(GatewayAccountContext $account, ?int $productId, \DateTimeInterface $from, \DateTimeInterface $to, ?int $actorId = null): ReconciliationRunRecord
    {
        $run = ReconciliationRunRecord::query()->create([
            'public_id' => (string) Str::ulid(),
            'payment_gateway_account_id' => $account->id,
            'product_id' => $productId,
            'initiated_by_user_id' => $actorId,
            'status' => 'running',
            'period_started_at' => $from,
            'period_ended_at' => $to,
            'started_at' => now(),
        ]);
        $summary = ['errors' => []];

        try {
            PaymentAttemptRecord::query()
                ->where('payment_gateway_account_id', $account->id)
                ->whereBetween('created_at', [$from, $to])
                ->whereIn('status', ['initiated', 'pending', 'processing', 'unknown', 'succeeded', 'failed'])
                ->when($productId, fn ($query) => $query->where('product_id', $productId))
                ->orderBy('id')
                ->chunkById(100, function ($attempts) use ($run, $account, &$summary): void {
                    $inquiry = $this->gateways->statusInquiry($account->gatewayCode);
                    foreach ($attempts as $attempt) {
                        $provider = null;
                        $error = null;
                        if ($attempt->provider_transaction_reference !== null) {
                            try {
                                $provider = $inquiry->inquire($account, new ProviderStatusInquiryRequest(transactionId: $attempt->provider_transaction_reference, orderId: $attempt->provider_order_id, merchantOrderId: $attempt->provider_order_id ?? $attempt->public_id));
                            } catch (\Throwable $exception) {
                                $error = $exception->getMessage();
                                $summary['errors'][] = 'attempt '.$attempt->public_id.': inquiry unavailable';
                            }
                        }
                        $classification = $this->classifier->classify($attempt, $provider);
                        $this->storeItem($run, $attempt, $provider, $classification, $error);
                    }
                });

            $run->refresh()->forceFill([
                'status' => 'completed',
                'finished_at' => now(),
                'items_checked' => $run->items()->count(),
                'items_matched' => $run->items()->where('classification', 'MATCHED')->count(),
                'items_mismatched' => $run->items()->whereNotIn('classification', ['MATCHED'])->count(),
                'items_resolved' => $run->items()->where('resolution', 'matched')->count(),
                'items_unresolved' => $run->items()->where('resolution', 'unresolved')->count(),
                'summary' => $summary,
            ])->save();
        } catch (\Throwable $exception) {
            $run->forceFill(['status' => 'failed', 'finished_at' => now(), 'summary' => ['errors' => ['reconciliation failed']]])->save();
            throw $exception;
        }

        $this->audit->record('reconciliation.run.completed', ReconciliationRunRecord::class, (string) $run->public_id, $productId, ['items_checked' => $run->items_checked, 'items_mismatched' => $run->items_mismatched], $actorId);

        return $run->fresh();
    }

    /** @param array{classification: string, resolution: string} $classification */
    private function storeItem(ReconciliationRunRecord $run, PaymentAttemptRecord $attempt, ?ProviderTransactionStatus $provider, array $classification, ?string $error): void
    {
        $minorUnits = (int) DB::table('currencies')->where('code', $attempt->currency_code)->value('minor_units');
        $providerAmount = $provider?->amountMinor === null ? null : ($minorUnits > 0 ? bcdiv($provider->amountMinor, '1'.str_repeat('0', $minorUnits), $minorUnits) : $provider->amountMinor);
        ReconciliationItemRecord::query()->updateOrCreate(
            ['reconciliation_run_id' => $run->getKey(), 'payment_intent_id' => $attempt->payment_intent_id],
            [
                'product_id' => $attempt->product_id,
                'payment_attempt_id' => $attempt->getKey(),
                'expected_amount' => $attempt->amount,
                'actual_amount' => $providerAmount,
                'provider_amount' => $providerAmount,
                'currency_code' => $attempt->currency_code,
                'provider_currency_code' => $provider?->currency,
                'local_status' => $attempt->status,
                'provider_status' => $provider?->status ?? 'unavailable',
                'provider_reference' => $provider?->transactionId ?? $attempt->provider_transaction_reference,
                'classification' => $classification['classification'],
                'resolution' => $classification['resolution'],
                'evidence' => $provider?->evidence ?? ['error' => $error],
                'details' => $error === null ? [] : ['error' => 'provider inquiry unavailable'],
            ],
        );
    }
}
