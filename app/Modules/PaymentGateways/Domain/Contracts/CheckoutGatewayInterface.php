<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

use App\Modules\PaymentGateways\Domain\Services\CheckoutContext;
use App\Modules\PaymentGateways\Domain\Services\CheckoutResult;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;

interface CheckoutGatewayInterface
{
    public function createCheckout(GatewayAccountContext $account, CheckoutContext $context): CheckoutResult;
}
