<?php

namespace App\Modules\PaymentGateways\Domain\Services;

final readonly class WebhookContext
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public array $payload,
        public string $rawPayload,
        public string $signature,
    ) {}
}
