<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Models\User;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

final class AssignUserPermission
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, Product $product, Permission $permission, int $actorId): void
    {
        if (! PermissionCatalog::isImplemented($permission->name) || $permission->guard_name !== 'web') {
            throw ValidationException::withMessages(['permission' => 'Only implemented catalog permissions may be assigned.']);
        }
        if (! $user->canAccessProduct($product->getKey())) {
            throw ValidationException::withMessages(['user' => 'The user must have active membership before permission assignment.']);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        $user->givePermissionTo($permission);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->audit->record('permission.assigned', 'user', (string) $user->getKey(), $product->getKey(), [
            'permission_id' => $permission->getKey(),
        ], $actorId);
    }
}
