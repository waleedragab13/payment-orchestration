<?php

namespace App\Modules\PaymentGateways\Domain\Services;

use InvalidArgumentException;

final readonly class GatewayAccountContext
{
    /** @param array<string, mixed> $credentials @param array<string, mixed> $configuration */
    public function __construct(
        public int $id,
        public ?int $productId,
        public string $gatewayCode,
        public string $environment,
        public array $credentials,
        public array $configuration,
        public array $previousCredentials = [],
    ) {
        if ($id < 1 || ($productId !== null && $productId < 1)) {
            throw new InvalidArgumentException('Gateway account identity is invalid.');
        }
    }

    /** @return list<string> */
    public function credentialCandidates(string $key): array
    {
        $values = [];
        foreach ([$this->credentials, ...$this->previousCredentials] as $credentials) {
            $value = $credentials[$key] ?? null;
            if (is_string($value) && $value !== '' && ! in_array($value, $values, true)) {
                $values[] = $value;
            }
        }

        return $values;
    }
}
