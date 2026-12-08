<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayDiagnosticResult;

interface GatewayDiagnosticsInterface
{
    public function diagnose(GatewayAccountContext $account): GatewayDiagnosticResult;
}
