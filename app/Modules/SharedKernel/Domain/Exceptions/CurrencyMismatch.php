<?php

namespace App\Modules\SharedKernel\Domain\Exceptions;

use DomainException;

final class CurrencyMismatch extends DomainException
{
    public function __construct(string $expected, string $actual)
    {
        parent::__construct(sprintf('Currency mismatch: expected %s, received %s.', $expected, $actual));
    }
}
