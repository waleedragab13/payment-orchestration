<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Models\User;
use App\Modules\AccessControl\Domain\Services\ProductContext;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class AssignProductRole
{
    public function __construct(
        private readonly ProductContext $context,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(User $user, Product $product, Role $role, int $actorId): void
    {
        if ($this->context->requireId() !== $product->getKey()) {
            throw ValidationException::withMessages(['product' => 'The active product context does not match the target product.']);
        }
        if ($role->name === 'super-admin') {
            throw ValidationException::withMessages(['role' => 'The protected global role cannot be assigned from this workflow.']);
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
