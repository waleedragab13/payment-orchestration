<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class UpdateProductRole
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Role $role, string $name, int $actorId): Role
    {
        if (PermissionCatalog::isSystemRole($role->name) || PermissionCatalog::isSystemRole(strtolower($name))) {
            throw ValidationException::withMessages(['name' => 'The protected global role cannot be changed.']);
        }
        $role->name = $name;
        $role->save();
        $this->audit->record('role.updated', 'role', (string) $role->getKey(), $role->product_id, [], $actorId);

        return $role->refresh();
    }
}
