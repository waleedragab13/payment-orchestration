<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\AccessControl\Domain\Services\ProductContext;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CreateProductRole
{
    public function __construct(private readonly ProductContext $context) {}

    public function execute(string $name, string $guard = 'web', ?int $productId = null): Role
    {
        if (PermissionCatalog::isSystemRole(strtolower($name))) {
            throw ValidationException::withMessages(['name' => 'System roles are managed by the application catalog.']);
        }

        $productId ??= $this->context->requireId();
        app(PermissionRegistrar::class)->setPermissionsTeamId($productId);

        return Role::query()->create([
            'product_id' => $productId,
            'name' => $name,
            'guard_name' => $guard,
        ]);
    }
}
