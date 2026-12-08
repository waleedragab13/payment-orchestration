<?php

namespace App\Modules\Identity\Application\UseCases;

use App\Models\User;
use App\Modules\AccessControl\Application\UseCases\AssignUserPermission;
use App\Modules\AccessControl\Application\UseCases\AssignUserRole;
use App\Modules\AccessControl\Application\UseCases\GrantProductAccess;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Identity\Application\DTOs\CreateUserData;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CreateUser
{
    public function __construct(
        private readonly GrantProductAccess $grantProductAccess,
        private readonly AssignUserRole $assignUserRole,
        private readonly AssignUserPermission $assignUserPermission,
    ) {}

    public function execute(CreateUserData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $isSuperAdmin = $data->accessType === 'super_admin';
            $isPlatformAdmin = $data->accessType === 'platform_admin';
            $globalRole = match ($data->accessType) {
                'security_admin' => 'security-admin',
                'operations_admin' => 'operations-admin',
                default => null,
            };
            $actor = User::query()->findOrFail($data->actorId);
            if (($isSuperAdmin || $isPlatformAdmin || $globalRole !== null) && ! $actor->hasGlobalSuperAdminRole()) {
                throw ValidationException::withMessages(['access_type' => 'Only a Super Admin can create a platform-level administrator.']);
            }

            $user = User::create([
                'public_id' => (string) Str::ulid(),
                'name' => $data->name,
                'email' => strtolower($data->email),
                'password' => $data->password,
                'is_active' => true,
                'is_super_admin' => $isSuperAdmin,
                'is_admin' => $isPlatformAdmin,
                'email_verified_at' => null,
            ]);

            if ($isSuperAdmin) {
                $this->assignSuperAdminAccess($user);

                return $user->fresh();
            }

            if ($isPlatformAdmin || $globalRole !== null) {
                $this->assignGlobalRoleAccess($user, $globalRole ?? 'platform-admin');

                return $user->fresh();
            }

            if (! $data->productId) {
                throw ValidationException::withMessages(['product_id' => 'A product is required for product-scoped access.']);
            }

            $product = Product::query()->active()->findOrFail($data->productId);
            $this->grantProductAccess->execute($user, $product, $data->actorId);

            $role = $this->resolveProductRole($data, $product);
            $this->assignUserRole->execute($user, $product, $role, $data->actorId);

            foreach ($data->permissionIds as $permissionId) {
                $permission = Permission::query()->whereKey($permissionId)->where('guard_name', 'web')->firstOrFail();
                if (! PermissionCatalog::isImplemented($permission->name)) {
                    throw ValidationException::withMessages(['permission_ids' => 'Only implemented catalog permissions may be assigned.']);
                }
                $this->assignUserPermission->execute($user, $product, $permission, $data->actorId);
            }

            return $user->fresh();
        });
    }

    private function resolveProductRole(CreateUserData $data, Product $product): Role
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());

        if ($data->accessType === 'product_admin') {
            return Role::query()->firstOrCreate([
                'product_id' => $product->getKey(),
                'name' => 'product-admin',
                'guard_name' => 'web',
            ]);
        }

        $role = Role::query()
            ->whereKey($data->roleId)
            ->where('product_id', $product->getKey())
            ->where('guard_name', 'web')
            ->first();

        if (! $role || PermissionCatalog::isGlobalRole($role->name)) {
            throw ValidationException::withMessages(['role_id' => 'Select a valid product role.']);
        }

        return $role;
    }

    private function assignSuperAdminAccess(User $user): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        $role = Role::query()->firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'], ['product_id' => null]);

        foreach (Product::query()->active()->pluck('id') as $productId) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($productId);
            $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }

    private function assignGlobalRoleAccess(User $user, string $roleName): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['product_id' => null]);

        foreach (Product::query()->active()->pluck('id') as $productId) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($productId);
            $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }
}
