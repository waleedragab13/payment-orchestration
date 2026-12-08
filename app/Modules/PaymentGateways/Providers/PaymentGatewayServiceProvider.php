<?php

namespace App\Modules\PaymentGateways\Providers;

use App\Modules\Identity\Presentation\Http\Middleware\EnsureActiveUser;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentGatewayAccountRecord;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\PaymentGateways\Presentation\Http\Controllers\AdminGatewayAccountController;
use App\Modules\PaymentGateways\Presentation\Policies\GatewayAccountPolicy;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PaymentGatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GatewayPluginCatalog::class, function ($app): GatewayPluginCatalog {
            $plugins = [];
            foreach ($this->discoverPluginClasses() as $pluginClass) {
                $plugin = $app->make($pluginClass);
                if ($plugin instanceof GatewayPluginInterface) {
                    $plugins[] = $plugin;
                }
            }

            return new GatewayPluginCatalog($plugins);
        });

        $this->app->singleton(GatewayRegistry::class, function ($app): GatewayRegistry {
            $registry = new GatewayRegistry;
            foreach ($app->make(GatewayPluginCatalog::class)->all() as $plugin) {
                $plugin->register($registry);
            }

            return $registry;
        });

        $this->app->singleton(GatewayAccountResolver::class);
    }

    public function boot(GatewayPluginCatalog $plugins): void
    {
        Gate::policy(PaymentGatewayAccountRecord::class, GatewayAccountPolicy::class);

        Route::middleware(['web', 'auth', EnsureActiveUser::class])
            ->prefix('admin')
            ->name('admin.')
            ->group(function (): void {
                Route::get('gateways', [AdminGatewayAccountController::class, 'catalog'])->name('gateways.index');
                Route::get('gateway-accounts', [AdminGatewayAccountController::class, 'index'])->name('gateway-accounts.index');
                Route::post('gateway-accounts', [AdminGatewayAccountController::class, 'store'])->name('gateway-accounts.store');
                Route::get('gateway-accounts/{account}', [AdminGatewayAccountController::class, 'show'])->name('gateway-accounts.show');
                Route::put('gateway-accounts/{account}', [AdminGatewayAccountController::class, 'update'])->name('gateway-accounts.update');
                Route::put('gateway-accounts/{account}/assignments', [AdminGatewayAccountController::class, 'assignments'])->name('gateway-accounts.assignments');
                Route::post('gateway-accounts/{account}/rotate', [AdminGatewayAccountController::class, 'rotate'])->name('gateway-accounts.rotate');
                Route::post('gateway-accounts/{account}/status', [AdminGatewayAccountController::class, 'status'])->name('gateway-accounts.status');
                Route::post('gateway-accounts/{account}/diagnose', [AdminGatewayAccountController::class, 'diagnose'])->name('gateway-accounts.diagnose');
            });

        foreach ($plugins->all() as $plugin) {
            $plugin->registerRoutes();
        }
    }

    /** @return list<class-string> */
    private function discoverPluginClasses(): array
    {
        $classes = [];
        foreach (File::allFiles(app_path('Modules/PaymentGateways')) as $file) {
            if (! str_ends_with($file->getFilename(), 'GatewayPlugin.php')) {
                continue;
            }

            $relative = str_replace(
                [app_path().DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR, '.php'],
                ['', '\\', ''],
                $file->getPathname(),
            );
            $class = 'App\\'.$relative;
            if (class_exists($class) && is_subclass_of($class, GatewayPluginInterface::class)) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return array_values(array_unique($classes));
    }
}
