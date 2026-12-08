<?php

namespace App\Modules\Payments\Application\DTOs;

final readonly class CreateHostedCheckoutData
{
    /** @param array<string, string> $billingData @param array<string, mixed> $metadata */
    public function __construct(
        public int $productId,
        public string $paymentIntentPublicId,
        public string $clientScope,
        public string $idempotencyKey,
        public string $requestHash,
        public string $gatewayCode,
        public ?string $environment,
        public string $paymentMethod,
        public array $billingData,
        public ?string $redirectionUrl,
        public array $metadata,
        public ?string $correlationId,
    ) {}
}
