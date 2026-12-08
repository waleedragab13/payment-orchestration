<?php

namespace App\Modules\PaymentGateways\Domain\Services;

readonly class HostedCheckoutResponse
{
    /** @param array<string, mixed> $safeMetadata */
    public function __construct(
        public string $providerIntentionId,
        public ?string $providerOrderId,
        public string $checkoutUrl,
        public array $safeMetadata = [],
    ) {}
}
