<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\ReconciliationItemRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\ReconciliationRunRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RecordProviderOnlyReconciliation
{
    public function __construct(
        private readonly GatewayRegistry $gateways,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(GatewayAccountContext $account, int $productId, string $providerReference, \DateTimeInterface $from, \DateTimeInterface $to, ?int $actorId = null): ReconciliationRunRecord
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

        $provider = $this->gateways->statusInquiry($account->gatewayCode)->inquire($account, new ProviderStatusInquiryRequest(transactionId: $providerReference));
        $minorUnits = (int) DB::table('currencies')->where('code', $provider->currency)->value('minor_units');
        $amount = $provider->amountMinor === null ? null : ($minorUnits > 0 ? bcdiv($provider->amountMinor, '1'.str_repeat('0', $minorUnits), $minorUnits) : $provider->amountMinor);

        ReconciliationItemRecord::query()->create([
            'reconciliation_run_id' => $run->getKey(),
            'product_id' => $productId,
            'expected_amount' => null,
            'actual_amount' => $amount,
            'provider_amount' => $amount,
            'currency_code' => $provider->currency,
            'provider_currency_code' => $provider->currency,
            'provider_status' => $provider->status,
            'provider_reference' => $provider->transactionId ?? $providerReference,
            'classification' => 'MISSING_PROVIDER_TRANSACTION',
            'resolution' => 'provider_only',
            'evidence' => $provider->evidence,
            'details' => ['source' => 'manual_provider_only_reconciliation'],
        ]);

        $run->forceFill([
            'status' => 'completed',
            'finished_at' => now(),
            'items_checked' => 1,
            'items_mismatched' => 1,
            'items_resolved' => 1,
            'items_unresolved' => 0,
            'summary' => ['provider_only' => 1],
        ])->save();
        $this->audit->record('reconciliation.provider_only.recorded', ReconciliationRunRecord::class, (string) $run->public_id, $productId, ['provider_reference' => $providerReference], $actorId);

        return $run->fresh();
    }
}
