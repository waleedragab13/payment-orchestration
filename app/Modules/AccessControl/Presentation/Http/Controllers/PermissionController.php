<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;

final class PermissionController extends Controller
{
    public function index(): Response
    {
        abort_unless(request()->user()->hasPlatformAdminAccess() || request()->user()->hasGlobalRole('security-admin'), 403);

        $definitions = collect(PermissionCatalog::definitions())->keyBy('name');
        $permissions = Permission::query()
            ->whereIn('name', array_column(PermissionCatalog::implemented(), 'name'))
            ->with('roles:id,name,product_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Permission $permission): array => [
                'id' => $permission->getKey(),
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
                'module' => $definitions->get($permission->name)['module'] ?? 'Other',
                'description' => $definitions->get($permission->name)['description'] ?? 'Legacy permission; review before use.',
                'roles' => $permission->roles->map(fn ($role): array => [
                    'id' => $role->getKey(),
                    'name' => $role->name,
                    'product_id' => $role->product_id,
                ])->values(),
            ])->values();

        return Inertia::render('Admin/Permissions/Index', [
            'permissions' => $permissions,
            'reserved' => collect(PermissionCatalog::definitions())
                ->filter(fn (array $permission): bool => $permission['reserved'] ?? false)
                ->values(),
        ]);
    }
}
