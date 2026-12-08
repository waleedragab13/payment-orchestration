<?php

namespace App\Modules\PaymentGateways\Domain\Exceptions;

use App\Modules\PaymentGateways\Domain\Enums\GatewayErrorCategory;

class GatewayTimeoutException extends GatewayException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, GatewayErrorCategory::ProviderTimeout, $previous);
    }
}
