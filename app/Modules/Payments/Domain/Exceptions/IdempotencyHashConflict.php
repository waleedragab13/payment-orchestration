<?php

namespace App\Modules\Payments\Domain\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class IdempotencyHashConflict extends HttpException
{
    public function __construct()
    {
        parent::__construct(409, 'The Idempotency-Key was already used with a different request.');
    }
}
