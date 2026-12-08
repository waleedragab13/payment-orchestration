<?php

use App\Modules\Integrations\Presentation\Http\Controllers\IntegrationContextController;
use App\Modules\Integrations\Presentation\Http\Middleware\AuthenticateIntegrationClient;
use App\Modules\Integrations\Presentation\Http\Middleware\EnsureIntegrationScope;
use App\Modules\Integrations\Presentation\Http\Middleware\RateLimitIntegrationClient;
use App\Modules\Integrations\Presentation\Http\Middleware\RequestId;
use App\Modules\Integrations\Presentation\Http\Middleware\RequireHttps;
use App\Modules\Payments\Presentation\Http\Controllers\HostedCheckoutController;
use App\Modules\Payments\Presentation\Http\Controllers\PaymentIntentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware([
        RequestId::class,
        RequireHttps::class,
        AuthenticateIntegrationClient::class,
        RateLimitIntegrationClient::class,
    ])
    ->group(function (): void {
        Route::get('/integration/context', IntegrationContextController::class)
            ->middleware(EnsureIntegrationScope::using('integration:context'))
            ->name('api.v1.integration.context');

        Route::post('/payment-intents', [PaymentIntentController::class, 'store'])
            ->middleware(EnsureIntegrationScope::using('payment-intents:create'))
            ->name('api.v1.payment-intents.store');
        Route::get('/payment-intents', [PaymentIntentController::class, 'index'])
            ->middleware(EnsureIntegrationScope::using('payment-intents:read'))
            ->name('api.v1.payment-intents.index');
        Route::get('/payment-intents/{publicId}', [PaymentIntentController::class, 'show'])
            ->middleware(EnsureIntegrationScope::using('payment-intents:read'))
            ->name('api.v1.payment-intents.show');
        Route::post('/payment-intents/{publicId}/cancel', [PaymentIntentController::class, 'cancel'])
            ->middleware(EnsureIntegrationScope::using('payment-intents:cancel'))
            ->name('api.v1.payment-intents.cancel');
        Route::post('/payment-intents/{publicId}/checkout', [HostedCheckoutController::class, 'store'])
            ->middleware(EnsureIntegrationScope::using('payment-intents:checkout'))
            ->name('api.v1.payment-intents.checkout');
    });
