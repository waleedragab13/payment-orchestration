<?php

namespace App\Modules\AccessControl\Application\UseCases;

use Spatie\Permission\Models\Permission;

final class CreatePermission
{
    public function execute(string $name, string $guard = 'web'): Permission
    {
        return Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => $guard]);
    }
}
