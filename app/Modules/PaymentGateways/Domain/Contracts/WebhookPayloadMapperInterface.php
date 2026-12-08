<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\VerifiedPaymentWebhookData;

interface WebhookPayloadMapperInterface
{
    /** @param array<string, mixed> $payload */
    public function map(array $payload, GatewayAccountContext $account): VerifiedPaymentWebhookData;
}
