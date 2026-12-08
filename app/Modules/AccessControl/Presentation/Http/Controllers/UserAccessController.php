<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AccessControl\Application\UseCases\AssignUserPermission;
use App\Modules\AccessControl\Application\UseCases\AssignUserRole;
use App\Modules\AccessControl\Application\UseCases\RemoveUserPermission;
use App\Modules\AccessControl\Application\UseCases\RemoveUserRole;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\AccessControl\Presentation\Http\Requests\AssignUserPermissionRequest;
use App\Modules\AccessControl\Presentation\Http\Requests\AssignUserRoleRequest;
use App\Modules\Products\Application\Services\ProductQueryService;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class UserAccessController extends Controller
{
    public function __construct(
        private readonly ProductQueryService $products,
        private readonly AssignUserRole $assignRole,
        private readonly RemoveUserRole $removeRole,
        private readonly AssignUserPermission $assignPermission,
        private readonly RemoveUserPermission $removePermission,
    ) {}

    public function index(User $user): Response
    {
        $products = $this->activeProducts();
        $requestedProductId = request()->integer('product_id');
        $productId = $requestedProductId ?: $products->first()?->getKey();
        $product = $productId ? $products->firstWhere('id', $productId) : null;

        abort_if($requestedProductId && ! $product, 404);

        if ($product) {
            $this->ensureCanManage($product);
            app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        }

        $assignedRoleIds = $product ? DB::table('model_has_roles')
            ->where('product_id', $product->getKey())
            ->where('model_type', User::class)
            ->where('model_id', $user->getKey())
            ->pluck('role_id') : collect();
        $assignedPermissionIds = $product ? DB::table('model_has_permissions')
            ->where('product_id', $product->getKey())
            ->where('model_type', User::class)
            ->where('model_id', $user->getKey())
            ->pluck('permission_id') : collect();

        return Inertia::render('Admin/Users/Access', [
            'user' => $user->only(['id', 'name', 'email']),
            'products' => $products->map(fn (Product $item): array => [
                'id' => $item->getKey(),
                'name' => $item->name,
                'code' => $item->code,
            ])->values(),
            'selectedProductId' => $product?->getKey(),
            'roles' => $product ? Role::query()->where('product_id', $product->getKey())->orderBy('name')->get(['id', 'name', 'guard_name'])->map(fn (Role $role): array => [
                ...$role->only(['id', 'name', 'guard_name']),
                'assigned' => $assignedRoleIds->contains($role->getKey()),
            ])->values() : [],
            'permissions' => Permission::query()
                ->whereIn('name', array_column(PermissionCatalog::implemented(), 'name'))
                ->orderBy('name')
                ->get(['id', 'name', 'guard_name'])->map(fn (Permission $permission): array => [
                    ...$permission->only(['id', 'name', 'guard_name']),
                    'assigned' => $assignedPermissionIds->contains($permission->getKey()),
                ])->values(),
        ]);
    }

    public function assignRole(AssignUserRoleRequest $request, User $user): RedirectResponse
    {
        $product = $this->productForRequest($request->integer('product_id'));
        $this->ensureCanManage($product);
        $role = Role::query()->whereKey($request->integer('role_id'))->where('product_id', $product->getKey())->firstOrFail();
        $this->assignRole->execute($user, $product, $role, $request->user()->getKey());

        return back()->with('status', 'Role assigned to user.');
    }

    public function revokeRole(User $user, Product $product, Role $role): RedirectResponse
    {
        $this->ensureCanManage($product);
        abort_unless((int) $role->product_id === $product->getKey(), 404);
        $this->removeRole->execute($user, $product, $role, request()->user()->getKey());

        return back()->with('status', 'Role removed from user.');
    }

    public function assignPermission(AssignUserPermissionRequest $request, User $user): RedirectResponse
    {
        $product = $this->productForRequest($request->integer('product_id'));
        $this->ensureCanManage($product);
        $permission = Permission::query()->findOrFail($request->integer('permission_id'));
        $this->assignPermission->execute($user, $product, $permission, $request->user()->getKey());

        return back()->with('status', 'Permission assigned to user.');
    }

    public function revokePermission(User $user, Product $product, Permission $permission): RedirectResponse
    {
        $this->ensureCanManage($product);
        $this->removePermission->execute($user, $product, $permission, request()->user()->getKey());

        return back()->with('status', 'Permission removed from user.');
    }

    private function activeProducts(): Collection
    {
        return $this->products->forUser(request()->user())
            ->filter(fn (Product $product): bool => $product->status === 'active' && $product->archived_at === null)
            ->values();
    }

    private function productForRequest(int $productId): Product
    {
        $product = $this->activeProducts()->firstWhere('id', $productId);
        abort_unless($product instanceof Product, 404);

        return $product;
    }

    private function ensureCanManage(Product $product): void
    {
        abort_unless($product->status === 'active' && $product->archived_at === null, 404);

        $actor = request()->user();
        if ($actor->hasPlatformAdminAccess()) {
            return;
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        abort_unless($actor->hasProductPermission($product->getKey(), 'roles.assign'), 403);
    }
}
