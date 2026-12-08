<?php

namespace App\Modules\Payments\Application\DTOs;

use InvalidArgumentException;

final readonly class CreatePaymentIntentData
{
    public readonly string $amount;

    public function __construct(
        public int $productId,
        public string $clientScope,
        public string $idempotencyKey,
        public string $requestHash,
        public string $sourceSubdomain,
        public string $externalReference,
        mixed $amount,
        public string $currencyCode,
        public ?string $description,
        public array $metadata,
        public ?string $correlationId,
    ) {
        if (! is_string($amount)) {
            throw new InvalidArgumentException('Payment amount must be supplied as a decimal string.');
        }

        $this->amount = $amount;
    }
}
