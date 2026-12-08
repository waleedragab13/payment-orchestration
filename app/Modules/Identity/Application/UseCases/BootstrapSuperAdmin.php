<?php

namespace App\Modules\Identity\Application\UseCases;

use App\Models\User;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class BootstrapSuperAdmin
{
    public function execute(string $email, string $name, string $password): User
    {
        return DB::transaction(function () use ($email, $name, $password): User {
            $user = User::query()->where('email', strtolower($email))->first();
            $user ??= new User(['public_id' => (string) Str::ulid()]);
            $user->fill([
                'name' => $name,
                'email' => strtolower($email),
                'password' => $password,
                'is_active' => true,
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ])->save();

            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
            $role = Role::query()->firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'], ['product_id' => null]);

            foreach (Product::query()->whereNull('archived_at')->pluck('id') as $productId) {
                app(PermissionRegistrar::class)->setPermissionsTeamId($productId);
                if (! $user->hasRole($role)) {
                    $user->assignRole($role);
                }
            }

            app(PermissionRegistrar::class)->setPermissionsTeamId(null);

            return $user->fresh();
        });
    }
}
