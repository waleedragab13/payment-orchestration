<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions;

use App\Modules\PaymentGateways\Infrastructure\Exceptions\GatewayTimeoutException as BaseGatewayTimeoutException;

final class GatewayTimeoutException extends BaseGatewayTimeoutException {}
