<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Models\User;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RemoveUserRole
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, Product $product, Role $role, int $actorId): void
    {
        if (PermissionCatalog::isGlobalRole($role->name)) {
            throw ValidationException::withMessages(['role' => 'Global system roles cannot be removed from product access here.']);
        }
        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        $user->removeRole($role);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->audit->record('role.revoked', 'user', (string) $user->getKey(), $product->getKey(), [
            'role_id' => $role->getKey(),
        ], $actorId);
    }
}
