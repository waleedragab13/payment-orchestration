<?php

namespace App\Modules\Payments\Application\DTOs;

use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;

final readonly class CreatePaymentIntentResult
{
    public function __construct(
        public PaymentIntentRecord $intent,
        public bool $replayed = false,
    ) {}
}
