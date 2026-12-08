<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AccessControl\Application\UseCases\CreateProductRole;
use App\Modules\AccessControl\Application\UseCases\DeleteProductRole;
use App\Modules\AccessControl\Application\UseCases\UpdateProductRole;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\AccessControl\Domain\Services\ProductContext;
use App\Modules\AccessControl\Presentation\Http\Requests\StoreRoleRequest;
use App\Modules\AccessControl\Presentation\Http\Requests\UpdateRoleRequest;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RoleController extends Controller
{
    public function __construct(
        private readonly CreateProductRole $create,
        private readonly DeleteProductRole $delete,
        private readonly UpdateProductRole $update,
        private readonly ProductContext $context,
    ) {}

    public function index(Product $product): Response
    {
        $this->authorize('view', $product);
        $roles = Role::query()->where('product_id', $this->context->requireId())->orderBy('name')->get();

        return Inertia::render('Admin/Products/Roles', compact('product', 'roles'));
    }

    public function create(Product $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('Admin/Products/RoleCreate', compact('product'));
    }

    public function show(Product $product, Role $role): Response
    {
        $this->authorize('view', $product);
        abort_unless((int) $role->product_id === $product->getKey(), 404);
        $role->load('permissions:id,name,guard_name');
        $userIds = DB::table('model_has_roles')
            ->where('product_id', $product->getKey())
            ->where('role_id', $role->getKey())
            ->where('model_type', User::class)
            ->pluck('model_id');

        return Inertia::render('Admin/Products/RoleDetails', [
            'product' => $product->only(['id', 'name', 'code']),
            'role' => $role->only(['id', 'name', 'guard_name', 'product_id']),
            'permissions' => Permission::query()
                ->whereIn('name', array_column(PermissionCatalog::implemented(), 'name'))
                ->orderBy('name')
                ->get(['id', 'name', 'guard_name'])
                ->map(fn (Permission $permission): array => [
                    ...$permission->only(['id', 'name', 'guard_name']),
                    'assigned' => $role->permissions->contains('id', $permission->getKey()),
                ])->values(),
            'users' => User::query()->whereIn('id', $userIds)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(StoreRoleRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $this->create->execute($request->string('name')->toString());

        return back()->with('status', 'Role created.');
    }

    public function destroy(Product $product, Role $role): RedirectResponse
    {
        $this->authorize('update', $product);
        abort_unless((int) $role->product_id === $product->getKey(), 404);
        $this->delete->execute($role, request()->user()->getKey());

        return back()->with('status', 'Role deleted.');
    }

    public function update(UpdateRoleRequest $request, Product $product, Role $role): RedirectResponse
    {
        $this->authorize('update', $product);
        abort_unless((int) $role->product_id === $product->getKey(), 404);
        $this->update->execute($role, $request->string('name')->toString(), $request->user()->getKey());

        return back()->with('status', 'Role updated.');
    }

    public function updatePermissions(Request $request, Product $product, Role $role): RedirectResponse
    {
        $this->authorize('update', $product);
        abort_unless((int) $role->product_id === $product->getKey(), 404);
        abort_if(PermissionCatalog::isSystemRole($role->name), 403, 'System roles cannot be customized.');

        $data = $request->validate(['permission_ids' => ['nullable', 'array'], 'permission_ids.*' => ['integer', 'exists:permissions,id']]);
        $allowedNames = array_column(PermissionCatalog::implemented(), 'name');
        $permissions = Permission::query()->whereIn('id', $data['permission_ids'] ?? [])->whereIn('name', $allowedNames)->get();

        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(AuditLogger::class)->record('role.permissions.updated', 'role', (string) $role->getKey(), $product->getKey(), [
            'permission_ids' => $permissions->modelKeys(),
        ], $request->user()->getKey());

        return back()->with('status', 'Role permissions updated.');
    }

    public function edit(Product $product, Role $role): Response
    {
        $this->authorize('update', $product);
        abort_unless((int) $role->product_id === $product->getKey(), 404);

        return Inertia::render('Admin/Products/RoleEdit', compact('product', 'role'));
    }
}
