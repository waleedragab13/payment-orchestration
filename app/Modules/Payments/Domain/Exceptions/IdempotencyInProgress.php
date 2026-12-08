<?php

namespace App\Modules\Payments\Domain\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class IdempotencyInProgress extends HttpException
{
    public function __construct()
    {
        parent::__construct(409, 'An identical payment request is already being processed. Retry with the same Idempotency-Key.');
    }
}
