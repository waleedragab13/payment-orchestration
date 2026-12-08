<?php

namespace App\Modules\Integrations\Providers;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Integrations\Infrastructure\Services\ProductClientRepository;
use App\Modules\Integrations\Infrastructure\Services\ProductScopeRepository;
use App\Modules\Integrations\Presentation\Http\Middleware\AuthenticateIntegrationClient;
use App\Modules\Integrations\Presentation\Policies\ProductApiClientPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Bridge\ClientRepository as PassportClientRepository;
use Laravel\Passport\Bridge\ScopeRepository;

final class IntegrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ScopeRepository::class, ProductScopeRepository::class);
        $this->app->bind(PassportClientRepository::class, ProductClientRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(ProductApiClient::class, ProductApiClientPolicy::class);

        RateLimiter::for('oauth-token', fn (Request $request): Limit => Limit::perMinute((int) config('integrations.oauth_token_rate_limit_per_minute', 10))->by((string) $request->ip()));

        $this->app['router']->aliasMiddleware('integration.client', AuthenticateIntegrationClient::class);
    }
}
