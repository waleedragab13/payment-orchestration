<?php

namespace App\Modules\Payments\Domain\Events;

final readonly class PaymentIntentCreated
{
    public function __construct(public string $paymentIntentId, public string $externalReference, public string $amount, public string $currency) {}

    public function type(): string
    {
        return 'payment_intent.created';
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return ['payment_intent_id' => $this->paymentIntentId, 'external_reference' => $this->externalReference, 'amount' => $this->amount, 'currency' => $this->currency];
    }
}
