<?php

namespace App\Modules\PaymentGateways\Domain\Services;

readonly class ProviderTransactionStatus
{
    /** @param array<string, mixed> $evidence */
    public function __construct(
        public string $status,
        public bool $authoritative,
        public ?string $transactionId,
        public ?string $orderId,
        public ?string $amountMinor,
        public ?string $currency,
        public ?int $integrationId,
        public array $evidence = [],
    ) {}

    public function isSuccessful(): bool
    {
        return $this->status === 'succeeded';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
