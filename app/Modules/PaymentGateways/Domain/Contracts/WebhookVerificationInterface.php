<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;

interface WebhookVerificationInterface
{
    /** @param array<string, mixed> $payload */
    public function verify(array $payload, string $providedSignature, GatewayAccountContext $account, ?string $rawPayload = null): bool;
}
