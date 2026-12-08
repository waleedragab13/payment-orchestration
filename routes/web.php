<?php

use App\Modules\AccessControl\Presentation\Http\Controllers\MembershipController;
use App\Modules\AccessControl\Presentation\Http\Controllers\PermissionController;
use App\Modules\AccessControl\Presentation\Http\Controllers\ProductContextController;
use App\Modules\AccessControl\Presentation\Http\Controllers\RoleController;
use App\Modules\AccessControl\Presentation\Http\Controllers\RoleDirectoryController;
use App\Modules\AccessControl\Presentation\Http\Controllers\UserAccessController;
use App\Modules\AccessControl\Presentation\Http\Middleware\ResolveProductContext;
use App\Modules\Currencies\Presentation\Http\Controllers\ProductCurrencyController;
use App\Modules\Identity\Presentation\Http\Controllers\UserController;
use App\Modules\Identity\Presentation\Http\Middleware\EnsureActiveUser;
use App\Modules\Integrations\Presentation\Http\Controllers\IntegrationPlaygroundController;
use App\Modules\Integrations\Presentation\Http\Controllers\ProductApiClientController;
use App\Modules\Notifications\Presentation\Http\Controllers\AdminWebhookDeliveryRetryController;
use App\Modules\PaymentGateways\Presentation\Http\Controllers\AdminReconciliationController;
use App\Modules\PaymentGateways\Presentation\Http\Controllers\AdminWebhookRetryController;
use App\Modules\Payments\Presentation\Http\Controllers\AdminPaymentIntentController;
use App\Modules\Payments\Presentation\Http\Controllers\AdminPaymentInvestigationController;
use App\Modules\Products\Presentation\Http\Controllers\DashboardController;
use App\Modules\Products\Presentation\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', EnsureActiveUser::class])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/admin/context', [ProductContextController::class, 'index'])->name('admin.context.index');
    Route::post('/admin/context', [ProductContextController::class, 'store'])->name('admin.context.store');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('users/{user}/access', [UserAccessController::class, 'index'])->name('users.access.index');
        Route::post('users/{user}/access/roles', [UserAccessController::class, 'assignRole'])->name('users.access.roles.assign');
        Route::delete('users/{user}/access/roles/{product}/{role}', [UserAccessController::class, 'revokeRole'])->name('users.access.roles.revoke');
        Route::post('users/{user}/access/permissions', [UserAccessController::class, 'assignPermission'])->name('users.access.permissions.assign');
        Route::delete('users/{user}/access/permissions/{product}/{permission}', [UserAccessController::class, 'revokePermission'])->name('users.access.permissions.revoke');
        Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::resource('products', ProductController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::post('products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
        Route::get('roles', [RoleDirectoryController::class, 'index'])->name('roles.index');
        Route::get('roles/create', [RoleDirectoryController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleDirectoryController::class, 'store'])->name('roles.store');
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
    });

    Route::prefix('admin/products/{product}')
        ->name('admin.products.')
        ->middleware(ResolveProductContext::class)
        ->group(function (): void {
            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
            Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
            Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
            Route::get('roles/{role}', [RoleController::class, 'show'])->name('roles.show');
            Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
            Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
            Route::get('memberships', [MembershipController::class, 'index'])->name('memberships.index');
            Route::post('memberships', [MembershipController::class, 'grant'])->name('memberships.grant');
            Route::post('memberships/roles', [MembershipController::class, 'assignRole'])->name('memberships.assign-role');
            Route::get('api-clients', [ProductApiClientController::class, 'index'])->name('api-clients.index');
            Route::post('api-clients', [ProductApiClientController::class, 'store'])->name('api-clients.store');
            Route::post('api-clients/{apiClient}/rotate', [ProductApiClientController::class, 'rotate'])->name('api-clients.rotate');
            Route::post('api-clients/{apiClient}/revoke', [ProductApiClientController::class, 'revoke'])->name('api-clients.revoke');
            Route::post('api-clients/{apiClient}/disable', [ProductApiClientController::class, 'disable'])->name('api-clients.disable');
            Route::get('currencies', [ProductCurrencyController::class, 'index'])->name('currencies.index');
            Route::post('currencies', [ProductCurrencyController::class, 'store'])->name('currencies.store');
            Route::delete('currencies/{currency}', [ProductCurrencyController::class, 'destroy'])->name('currencies.destroy');
            Route::get('integration-playground', [IntegrationPlaygroundController::class, 'index'])->name('integration-playground.index');
            Route::post('integration-playground/token', [IntegrationPlaygroundController::class, 'token'])->name('integration-playground.token');
            Route::post('integration-playground/payment-intents', [IntegrationPlaygroundController::class, 'createIntent'])->name('integration-playground.payment-intents');
            Route::post('integration-playground/checkout', [IntegrationPlaygroundController::class, 'checkout'])->name('integration-playground.checkout');
            Route::post('integration-playground/paytabs-callback', [IntegrationPlaygroundController::class, 'simulatePayTabsCallback'])->name('integration-playground.paytabs-callback');
            Route::get('payment-intents', [AdminPaymentIntentController::class, 'index'])->name('payment-intents.index');
            Route::get('payment-intents/{publicId}', [AdminPaymentIntentController::class, 'show'])->name('payment-intents.show');
            Route::post('payment-intents/{publicId}/cancel', [AdminPaymentIntentController::class, 'cancel'])->name('payment-intents.cancel');
            Route::get('reconciliation', [AdminReconciliationController::class, 'index'])->name('reconciliation.index');
            Route::post('reconciliation', [AdminReconciliationController::class, 'store'])->name('reconciliation.store');
            Route::post('reconciliation/provider-only', [AdminReconciliationController::class, 'storeProviderOnly'])->name('reconciliation.provider-only');
            Route::get('reconciliation/{publicId}', [AdminReconciliationController::class, 'show'])->name('reconciliation.show');
            Route::get('investigations', [AdminPaymentInvestigationController::class, 'index'])->name('investigations.index');
            Route::get('investigations/{publicId}', [AdminPaymentInvestigationController::class, 'show'])->name('investigations.show');
            Route::post('investigations/{publicId}/attempts/{attempt}/inquire', [AdminPaymentInvestigationController::class, 'inquire'])->name('investigations.inquire');
            Route::post('webhook-events/{event}/retry', AdminWebhookRetryController::class)->name('webhook-events.retry');
            Route::post('webhook-deliveries/{delivery}/retry', AdminWebhookDeliveryRetryController::class)->name('webhook-deliveries.retry');
        });
});
