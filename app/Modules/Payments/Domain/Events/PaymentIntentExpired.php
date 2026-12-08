<?php

namespace App\Modules\Payments\Domain\Events;

final readonly class PaymentIntentExpired
{
    public function __construct(public string $paymentIntentId) {}

    public function type(): string
    {
        return 'payment_intent.expired';
    }

    /** @return array<string, string> */
    public function payload(): array
    {
        return ['payment_intent_id' => $this->paymentIntentId, 'status' => 'expired'];
    }
}
