<?php

namespace App\Modules\Payments\Domain\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class ExternalReferenceConflict extends HttpException
{
    public function __construct()
    {
        parent::__construct(409, 'The external reference is already associated with a payment intent in this product.');
    }
}
