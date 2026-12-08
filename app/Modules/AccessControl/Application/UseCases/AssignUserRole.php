<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Models\User;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class AssignUserRole
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, Product $product, Role $role, int $actorId): void
    {
        if ((int) $role->product_id !== $product->getKey()) {
            throw ValidationException::withMessages(['role' => 'The role does not belong to this product.']);
        }
        if ($role->name === 'super-admin') {
            throw ValidationException::withMessages(['role' => 'The protected global role cannot be assigned here.']);
        }
        if (! $user->canAccessProduct($product->getKey())) {
            throw ValidationException::withMessages(['user' => 'The user must have active membership before role assignment.']);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($product->getKey());
        $user->assignRole($role);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->audit->record('role.assigned', 'user', (string) $user->getKey(), $product->getKey(), [
            'role_id' => $role->getKey(),
        ], $actorId);
    }
}
