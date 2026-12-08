<?php

namespace App\Modules\Payments\Domain\Exceptions;

use DomainException;

final class InvalidPaymentTransition extends DomainException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct(sprintf('Payment intent cannot transition from %s to %s.', $from, $to));
    }
}
