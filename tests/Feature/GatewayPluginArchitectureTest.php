<?php

namespace Tests\Feature;

use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class GatewayPluginArchitectureTest extends TestCase
{
    public function test_gateway_plugins_are_auto_discovered_and_register_shared_capabilities(): void
    {
        $registry = app(GatewayRegistry::class);

        $this->assertNotNull($registry->hostedCheckout('paymob'));
        $this->assertNotNull($registry->hostedCheckout('paytabs'));
        $this->assertNotNull($registry->statusInquiry('paymob'));
        $this->assertNotNull($registry->statusInquiry('paytabs'));
        $this->assertNotNull($registry->webhookVerifier('paymob'));
        $this->assertNotNull($registry->webhookVerifier('paytabs'));
        $this->assertNotNull($registry->webhookPayloadMapper('paymob'));
        $this->assertNotNull($registry->webhookPayloadMapper('paytabs'));
    }

    public function test_gateway_plugins_own_provider_routes(): void
    {
        $this->assertTrue(Route::has('api.v1.webhooks.paymob'));
        $this->assertTrue(Route::has('api.v1.webhooks.paytabs'));
        $this->assertTrue(Route::has('payments.return.paytabs'));
    }
}
