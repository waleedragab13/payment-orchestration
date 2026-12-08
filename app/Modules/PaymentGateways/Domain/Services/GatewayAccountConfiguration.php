<?php

namespace App\Modules\PaymentGateways\Domain\Services;

final readonly class GatewayAccountConfiguration
{
    /** @param array<string, mixed> $credentials @param array<string, mixed> $configuration */
    public function __construct(
        public string $environment,
        public array $credentials,
        public array $configuration,
    ) {}
}
