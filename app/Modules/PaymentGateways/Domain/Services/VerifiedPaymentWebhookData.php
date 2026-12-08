<?php

namespace App\Modules\PaymentGateways\Domain\Services;

readonly class VerifiedPaymentWebhookData
{
    /** @param array<string, mixed> $safeEvidence */
    public function __construct(
        public string $status,
        public string $transactionId,
        public ?string $providerOrderId,
        public ?string $providerIntentionId,
        public ?string $attemptPublicId,
        public string $amountMinor,
        public string $currency,
        public int $merchantAccountId,
        public ?string $occurredAt,
        public ?string $failureMessage,
        public string $source,
        public array $safeEvidence = [],
    ) {}
}
