<?php

namespace App\Modules\PaymentGateways\Domain\Contracts;

interface GatewayCapabilitiesInterface
{
    /** @return list<string> */
    public function capabilities(): array;
}
