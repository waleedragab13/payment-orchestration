<?php

namespace App\Modules\AccessControl\Providers;

use App\Models\User;
use App\Modules\AccessControl\Domain\Services\ProductContext;
use App\Modules\AccessControl\Presentation\Http\Middleware\ResolveProductContext;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use App\Modules\Products\Presentation\Policies\ProductPolicy;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;
use Illuminate\Support\Facades\Gate;

final class AccessControlServiceProvider extends AuthServiceProvider
{
    protected $policies = [
        Product::class => ProductPolicy::class,
    ];

    public function register(): void
    {
        $this->app->scoped(ProductContext::class, fn (): ProductContext => new ProductContext);
    }

    public function boot(GateContract $gate): void
    {
        $this->registerPolicies();
        Gate::before(function (User $user): ?bool {
            if (auth('web')->check() && app(ProductContext::class)->id() !== null && $user->hasGlobalSuperAdminRole()) {
                return true;
            }

            return null;
        });

        $this->app['router']->aliasMiddleware('product.context', ResolveProductContext::class);
    }
}
