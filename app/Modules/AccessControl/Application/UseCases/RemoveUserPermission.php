<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Models\User;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

final class RemoveUserPermission
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, Product $product, Permission $permission, int $actorId): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        $user->revokePermissionTo($permission);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->audit->record('permission.revoked', 'user', (string) $user->getKey(), $product->getKey(), [
            'permission_id' => $permission->getKey(),
        ], $actorId);
    }
}
