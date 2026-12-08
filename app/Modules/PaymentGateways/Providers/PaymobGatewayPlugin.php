<?php

namespace App\Modules\PaymentGateways\Providers;

use App\Modules\Integrations\Presentation\Http\Middleware\RequestId;
use App\Modules\Integrations\Presentation\Http\Middleware\RequireHttps;
use App\Modules\PaymentGateways\Domain\Services\GatewayCapabilities;
use App\Modules\PaymentGateways\Domain\Services\GatewayManifest;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobGatewayAdapter;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobGatewayDiagnostics;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobStatusInquiryService;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobWebhookPayloadMapper;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobWebhookVerifier;
use App\Modules\PaymentGateways\Presentation\Http\Controllers\PaymobWebhookController;
use Illuminate\Support\Facades\Route;

final class PaymobGatewayPlugin implements GatewayPluginInterface
{
    public function __construct(
        private readonly PaymobGatewayAdapter $gateway,
        private readonly PaymobStatusInquiryService $inquiry,
        private readonly PaymobWebhookVerifier $verifier,
        private readonly PaymobWebhookPayloadMapper $webhookMapper,
        private readonly PaymobGatewayDiagnostics $diagnostics,
    ) {}

    public function register(GatewayRegistry $registry): void
    {
        $registry->register($this->manifest());
    }

    public function manifest(): GatewayManifest
    {
        return new GatewayManifest(
            code: 'paymob',
            displayName: 'Paymob',
            checkout: $this->gateway,
            capabilities: new GatewayCapabilities(['hosted_checkout', 'webhooks', 'status_inquiry', 'client_credentials']),
            credentialSchema: [
                ['key' => 'auth_token', 'label' => 'Auth token', 'type' => 'password', 'secret' => true, 'required' => true, 'validation' => ['string', 'max:1000']],
                ['key' => 'secret_key', 'label' => 'Secret key', 'type' => 'password', 'secret' => true, 'required' => true, 'validation' => ['string', 'max:1000']],
                ['key' => 'public_key', 'label' => 'Public key', 'type' => 'text', 'secret' => false, 'required' => true, 'validation' => ['string', 'max:1000']],
                ['key' => 'hmac_secret', 'label' => 'HMAC secret', 'type' => 'password', 'secret' => true, 'required' => true, 'validation' => ['string', 'max:1000']],
            ],
            configurationSchema: [
                ['key' => 'regional_base_url', 'label' => 'Regional API URL', 'type' => 'url', 'required' => true, 'validation' => ['url', 'max:255']],
                ['key' => 'integration_ids', 'label' => 'Integration IDs', 'type' => 'json', 'required' => true, 'validation' => ['array']],
                ['key' => 'expiration_seconds', 'label' => 'Checkout expiration (seconds)', 'type' => 'number', 'required' => false, 'validation' => ['integer', 'min:60', 'max:86400']],
            ],
            inquiry: $this->inquiry,
            webhookVerifier: $this->verifier,
            webhookMapper: $this->webhookMapper,
            diagnostics: $this->diagnostics,
            webhookRouteName: 'api.v1.webhooks.paymob',
        );
    }

    public function registerRoutes(): void
    {
        Route::middleware([RequestId::class, RequireHttps::class])
            ->prefix('api/v1')
            ->group(function (): void {
                Route::post('/webhooks/paymob', [PaymobWebhookController::class, 'store'])
                    ->name('api.v1.webhooks.paymob');
            });
    }
}
