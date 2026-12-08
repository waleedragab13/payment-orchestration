<?php

namespace App\Modules\Payments\Application\DTOs;

final readonly class PreparePaymentAttemptData
{
    public function __construct(
        public int $productId,
        public string $paymentIntentPublicId,
        public int $paymentGatewayAccountId,
    ) {}
}
