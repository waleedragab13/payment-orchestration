<?php

namespace App\Modules\Products\Application\UseCases;

use App\Models\User;
use App\Modules\Products\Application\DTOs\CreateProductData;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CreateProduct
{
    public function execute(CreateProductData $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            $product = Product::query()->create([
                'public_id' => (string) Str::ulid(),
                'name' => $data->name,
                'code' => strtolower($data->code),
                'description' => $data->description,
                'status' => 'active',
            ]);

            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
            $superAdminRole = Role::query()->firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'], ['product_id' => null]);
            $adminRole = Role::query()->firstOrCreate(['name' => 'platform-admin', 'guard_name' => 'web'], ['product_id' => null]);
            app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
            foreach (User::query()->get()->filter(fn (User $user): bool => $user->hasPlatformAdminAccess()) as $platformAdmin) {
                $role = $platformAdmin->hasGlobalSuperAdminRole() ? $superAdminRole : $adminRole;
                if (! $platformAdmin->hasRole($role)) {
                    $platformAdmin->assignRole($role);
                }
            }
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);

            return $product;
        });
    }
}
