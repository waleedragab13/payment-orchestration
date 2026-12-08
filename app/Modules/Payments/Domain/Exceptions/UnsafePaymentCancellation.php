<?php

namespace App\Modules\Payments\Domain\Exceptions;

use RuntimeException;

final class UnsafePaymentCancellation extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The payment has an in-flight provider attempt and cannot be safely cancelled.');
    }
}
