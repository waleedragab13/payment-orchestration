<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class DeleteProductRole
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Role $role, int $actorId): void
    {
        if (PermissionCatalog::isSystemRole($role->name)) {
            throw ValidationException::withMessages(['role' => 'System roles cannot be deleted.']);
        }
        if (DB::table('model_has_roles')->where('role_id', $role->getKey())->exists()) {
            throw ValidationException::withMessages(['role' => 'Roles assigned to users cannot be deleted. Remove all assignments first.']);
        }

        $roleId = (string) $role->getKey();
        $productId = $role->product_id;
        $role->delete();
        $this->audit->record('role.deleted', 'role', $roleId, $productId, [], $actorId);
    }
}
