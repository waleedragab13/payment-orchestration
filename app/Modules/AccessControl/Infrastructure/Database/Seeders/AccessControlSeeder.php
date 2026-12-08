<?php

namespace App\Modules\AccessControl\Infrastructure\Database\Seeders;

use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId(null);

        $permissions = [];
        foreach (PermissionCatalog::implemented() as $definition) {
            $permissions[$definition['name']] = Permission::query()->firstOrCreate([
                'name' => $definition['name'],
                'guard_name' => 'web',
            ]);
        }

        foreach (['super-admin', 'platform-admin', 'security-admin', 'operations-admin'] as $roleName) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ], ['product_id' => null]);
            $names = $roleName === 'super-admin' ? array_keys($permissions) : PermissionCatalog::rolePermissions($roleName);
            $role->syncPermissions(array_values(array_intersect_key($permissions, array_flip($names))));
        }

        foreach (Product::query()->active()->get() as $product) {
            $registrar->setPermissionsTeamId($product->getKey());
            foreach (['product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer'] as $roleName) {
                $role = Role::query()->firstOrCreate([
                    'product_id' => $product->getKey(),
                    'name' => $roleName,
                    'guard_name' => 'web',
                ]);
                $role->syncPermissions(array_values(array_intersect_key($permissions, array_flip(PermissionCatalog::rolePermissions($roleName)))));
            }
        }

        $registrar->setPermissionsTeamId(null);
        $registrar->forgetCachedPermissions();
    }
}
