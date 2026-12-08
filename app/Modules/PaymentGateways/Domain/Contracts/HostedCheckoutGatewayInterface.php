<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutRequest;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutResponse;

interface HostedCheckoutGatewayInterface
{
    public function createHostedCheckout(
        GatewayAccountContext $account,
        HostedCheckoutRequest $request,
    ): HostedCheckoutResponse;
}
