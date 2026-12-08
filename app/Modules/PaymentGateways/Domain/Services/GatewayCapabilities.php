<?php

namespace App\Modules\PaymentGateways\Domain\Services;

use InvalidArgumentException;

final readonly class GatewayCapabilities
{
    /** @param list<string> $values */
    public function __construct(public array $values)
    {
        foreach ($values as $value) {
            if ($value === '' || ! is_string($value)) {
                throw new InvalidArgumentException('Gateway capabilities must be non-empty strings.');
            }
        }
    }

    public function supports(string $capability): bool
    {
        return in_array($capability, $this->values, true);
    }
}
