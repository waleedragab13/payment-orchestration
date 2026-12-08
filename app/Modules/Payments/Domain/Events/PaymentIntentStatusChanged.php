<?php

namespace App\Modules\Payments\Domain\Events;

final readonly class PaymentIntentStatusChanged
{
    public function __construct(public string $paymentIntentId, public string $fromStatus, public string $status) {}

    public function type(): string
    {
        return 'payment_intent.status_changed';
    }

    /** @return array<string, string> */
    public function payload(): array
    {
        return ['payment_intent_id' => $this->paymentIntentId, 'from_status' => $this->fromStatus, 'status' => $this->status];
    }
}
