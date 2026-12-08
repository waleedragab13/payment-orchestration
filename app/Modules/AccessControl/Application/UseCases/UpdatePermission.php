<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use Spatie\Permission\Models\Permission;

final class UpdatePermission
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Permission $permission, string $name, int $actorId): Permission
    {
        $permission->name = $name;
        $permission->save();
        $this->audit->record('permission.updated', 'permission', (string) $permission->getKey(), null, [], $actorId);

        return $permission->refresh();
    }
}
