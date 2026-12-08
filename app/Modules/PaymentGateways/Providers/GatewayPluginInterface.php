<?php

namespace App\Modules\PaymentGateways\Providers;

use App\Modules\PaymentGateways\Domain\Services\GatewayManifest;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;

interface GatewayPluginInterface
{
    public function manifest(): GatewayManifest;

    public function register(GatewayRegistry $registry): void;

    public function registerRoutes(): void;
}
