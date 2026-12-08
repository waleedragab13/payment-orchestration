<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::tokensCan([
            'integration:context' => 'Read the authenticated integration context.',
            'payment-intents:create' => 'Create payment intents for the authenticated product.',
            'payment-intents:read' => 'Read payment intents for the authenticated product.',
            'payment-intents:cancel' => 'Cancel eligible payment intents for the authenticated product.',
            'payment-intents:checkout' => 'Create a hosted checkout for the authenticated product.',
        ]);

        Passport::setDefaultScope([]);
        Passport::tokensExpireIn(now()->addMinutes((int) env('PASSPORT_ACCESS_TOKEN_TTL', 10)));
        Passport::clientCredentialsTokensExpireIn(now()->addMinutes((int) env('PASSPORT_CLIENT_CREDENTIALS_TTL', 10)));
    }
}
