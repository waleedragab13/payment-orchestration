<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Domain\Services\ProviderTransactionStatus;

interface PaymentStatusInquiryInterface
{
    public function inquire(GatewayAccountContext $account, ProviderStatusInquiryRequest $request): ProviderTransactionStatus;
}
