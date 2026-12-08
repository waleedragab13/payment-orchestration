<?php

namespace App\Modules\PaymentGateways\Domain\Exceptions;

use App\Modules\PaymentGateways\Domain\Enums\GatewayErrorCategory;
use RuntimeException;

class GatewayException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly GatewayErrorCategory $category = GatewayErrorCategory::ProviderValidation,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
