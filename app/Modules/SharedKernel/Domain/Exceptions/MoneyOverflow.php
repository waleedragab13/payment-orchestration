<?php

namespace App\Modules\SharedKernel\Domain\Exceptions;

use DomainException;

final class MoneyOverflow extends DomainException
{
    public function __construct()
    {
        parent::__construct('The monetary operation exceeds the signed 64-bit integer range.');
    }
}
