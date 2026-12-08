<?php

namespace App\Modules\PaymentGateways\Providers;

use App\Modules\Integrations\Presentation\Http\Middleware\RequestId;
use App\Modules\Integrations\Presentation\Http\Middleware\RequireHttps;
use App\Modules\PaymentGateways\Domain\Services\GatewayCapabilities;
use App\Modules\PaymentGateways\Domain\Services\GatewayManifest;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsGatewayAdapter;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsGatewayDiagnostics;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsStatusInquiryService;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookPayloadMapper;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookVerifier;
use App\Modules\PaymentGateways\Presentation\Http\Controllers\PayTabsReturnController;
use App\Modules\PaymentGateways\Presentation\Http\Controllers\PayTabsWebhookController;
use Illuminate\Support\Facades\Route;

final class PayTabsGatewayPlugin implements GatewayPluginInterface
{
    public function __construct(
        private readonly PayTabsGatewayAdapter $gateway,
        private readonly PayTabsStatusInquiryService $inquiry,
        private readonly PayTabsWebhookVerifier $verifier,
        private readonly PayTabsWebhookPayloadMapper $webhookMapper,
        private readonly PayTabsGatewayDiagnostics $diagnostics,
    ) {}

    public function register(GatewayRegistry $registry): void
    {
        $registry->register($this->manifest());
    }

    public function manifest(): GatewayManifest
    {
        return new GatewayManifest(
            code: 'paytabs',
            displayName: 'PayTabs',
            checkout: $this->gateway,
            capabilities: new GatewayCapabilities(['hosted_checkout', 'webhooks', 'status_inquiry']),
            credentialSchema: [
                ['key' => 'server_key', 'label' => 'Server key', 'type' => 'password', 'secret' => true, 'required' => true, 'validation' => ['string', 'max:1000']],
            ],
            configurationSchema: [
                ['key' => 'profile_id', 'label' => 'Profile ID', 'type' => 'number', 'required' => true, 'validation' => ['integer', 'min:1']],
                ['key' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => array_keys(config('paytabs.regions', [])), 'required' => true, 'validation' => ['string']],
                ['key' => 'payment_methods', 'label' => 'Payment methods', 'type' => 'list', 'required' => true, 'validation' => ['array', 'min:1']],
                ['key' => 'api_base_url', 'label' => 'Regional API URL', 'type' => 'url', 'required' => false, 'validation' => ['url', 'max:255']],
            ],
            supportedRegions: array_keys(config('paytabs.regions', [])),
            inquiry: $this->inquiry,
            webhookVerifier: $this->verifier,
            webhookMapper: $this->webhookMapper,
            diagnostics: $this->diagnostics,
            webhookRouteName: 'api.v1.webhooks.paytabs',
            returnRouteName: 'payments.return.paytabs',
        );
    }

    public function registerRoutes(): void
    {
        Route::middleware([RequestId::class, RequireHttps::class])
            ->prefix('api/v1')
            ->group(function (): void {
                Route::post('/webhooks/paytabs', [PayTabsWebhookController::class, 'store'])
                    ->name('api.v1.webhooks.paytabs');
            });

        Route::middleware('web')
            ->post('/payments/return/paytabs', [PayTabsReturnController::class, 'store'])
            ->name('payments.return.paytabs');
    }
}
