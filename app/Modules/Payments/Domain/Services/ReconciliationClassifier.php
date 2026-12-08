<?php

namespace App\Modules\Payments\Domain\Services;

use App\Modules\PaymentGateways\Domain\Services\ProviderTransactionStatus;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;

final class ReconciliationClassifier
{
    /** @return array{classification: string, resolution: string} */
    public function classify(PaymentAttemptRecord $attempt, ?ProviderTransactionStatus $provider, bool $accountMatches = true): array
    {
        if (! $accountMatches) {
            return ['classification' => 'MERCHANT_ACCOUNT_MISMATCH', 'resolution' => 'unresolved'];
        }
        if ($provider === null) {
            return ['classification' => 'MISSING_PROVIDER_TRANSACTION', 'resolution' => 'unresolved'];
        }
        if ($provider->status === 'pending') {
            return ['classification' => 'UNKNOWN_PROVIDER_STATUS', 'resolution' => 'unresolved'];
        }
        if ($provider->currency !== $attempt->currency_code) {
            return ['classification' => 'CURRENCY_MISMATCH', 'resolution' => 'unresolved'];
        }
        if ($provider->amountMinor !== $attempt->money()->toMinorUnitsString()) {
            return ['classification' => 'AMOUNT_MISMATCH', 'resolution' => 'unresolved'];
        }
        if ($provider->isSuccessful() && in_array($attempt->status, ['initiated', 'pending', 'processing', 'unknown'], true)) {
            return ['classification' => 'PROVIDER_SUCCEEDED_LOCAL_PENDING', 'resolution' => 'unresolved'];
        }
        if ($provider->isFailed() && in_array($attempt->status, ['initiated', 'pending', 'processing', 'unknown'], true)) {
            return ['classification' => 'PROVIDER_FAILED_LOCAL_PENDING', 'resolution' => 'unresolved'];
        }
        if ($provider->isSuccessful() && $attempt->status === 'succeeded') {
            return ['classification' => 'MATCHED', 'resolution' => 'matched'];
        }
        if ($attempt->status === 'succeeded' && ! $provider->isSuccessful()) {
            return ['classification' => 'LOCAL_SUCCEEDED_PROVIDER_NOT_CONFIRMED', 'resolution' => 'unresolved'];
        }

        return ['classification' => 'UNKNOWN_PROVIDER_STATUS', 'resolution' => 'unresolved'];
    }
}
