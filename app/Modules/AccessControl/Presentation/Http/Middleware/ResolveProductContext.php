<?php

namespace App\Modules\AccessControl\Presentation\Http\Middleware;

use App\Modules\AccessControl\Domain\Services\ProductContext;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

final class ResolveProductContext
{
    public function __construct(private readonly ProductContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        abort_unless($user?->is_active, 403);

        $routeProduct = $request->route('product');
        $productId = is_object($routeProduct) ? $routeProduct->getKey() : ($routeProduct ?: $request->session()->get('active_product_id'));
        abort_unless(is_numeric($productId), 400, 'A product context is required.');

        $product = Product::query()->whereKey((int) $productId)->whereNull('archived_at')->firstOrFail();
        abort_unless($user->canAccessProduct($product->getKey()), 403);

        $this->context->set((int) $product->getKey());
        $request->session()->put('active_product_id', $product->getKey());
        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $next($request);
        } finally {
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
            $this->context->clear();
        }
    }
}
