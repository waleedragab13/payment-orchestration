<?php

namespace App\Modules\PaymentGateways\Domain\Services;

readonly class ProviderStatusInquiryRequest
{
    public function __construct(
        public ?string $transactionId = null,
        public ?string $orderId = null,
        public ?string $merchantOrderId = null,
    ) {}
}
