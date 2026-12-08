<?php

namespace App\Modules\PaymentGateways\Domain\Services;

use App\Modules\SharedKernel\Domain\ValueObjects\Money;

readonly class HostedCheckoutRequest
{
    /** @param array<string, string> $billingData @param array<string, mixed> $metadata */
    public function __construct(
        public string $attemptPublicId,
        public string $description,
        public Money $money,
        public string $paymentMethod,
        public array $billingData,
        public ?string $notificationUrl,
        public ?string $redirectionUrl,
        public array $metadata = [],
    ) {}
}
