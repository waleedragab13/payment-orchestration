<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use Spatie\Permission\Models\Permission;

final class DeletePermission
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Permission $permission, int $actorId): void
    {
        $id = (string) $permission->getKey();
        $permission->delete();
        $this->audit->record('permission.deleted', 'permission', $id, null, [], $actorId);
    }
}
