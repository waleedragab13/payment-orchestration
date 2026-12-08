<?php

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Identity\Application\DTOs\CreateUserData;
use App\Modules\Identity\Application\UseCases\CreateUser;
use App\Modules\Identity\Application\UseCases\SetUserStatus;
use App\Modules\Identity\Application\UseCases\UpdateUser;
use App\Modules\Identity\Presentation\Http\Requests\StoreUserRequest;
use App\Modules\Identity\Presentation\Http\Requests\UpdateUserRequest;
use App\Modules\Products\Application\Services\ProductQueryService;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class UserController extends Controller
{
    public function __construct(
        private readonly CreateUser $create,
        private readonly SetUserStatus $setStatus,
        private readonly UpdateUser $update,
        private readonly ProductQueryService $products,
    ) {}

    public function index(): Response
    {
        abort_unless(request()->user()->hasUserAdministrationAccess(), 403);

        return Inertia::render('Admin/Users/Index', ['users' => User::query()->orderBy('name')->paginate(25)]);
    }

    public function create(): Response
    {
        abort_unless(request()->user()->hasUserAdministrationAccess(), 403);

        $products = $this->products->forUser(request()->user())
            ->filter(fn (Product $product): bool => $product->status === 'active' && $product->archived_at === null)
            ->values();
        $roles = Role::query()
            ->whereIn('product_id', $products->modelKeys())
            ->where('guard_name', 'web')
            ->where('name', '!=', 'super-admin')
            ->orderBy('name')
            ->get(['id', 'product_id', 'name'])
            ->groupBy('product_id');

        return Inertia::render('Admin/Users/Create', [
            'products' => $products->map(fn (Product $product): array => [
                'id' => $product->getKey(),
                'name' => $product->name,
                'code' => $product->code,
            ])->values(),
            'roles' => $roles,
            'permissions' => Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', array_column(PermissionCatalog::implemented(), 'name'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'canCreatePlatformAdmin' => request()->user()->hasGlobalSuperAdminRole(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->create->execute(new CreateUserData(
            name: $request->string('name')->toString(),
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            accessType: $request->string('access_type')->toString(),
            productId: $request->integer('product_id') ?: null,
            roleId: $request->integer('role_id') ?: null,
            permissionIds: array_map('intval', $request->input('permission_ids', [])),
            actorId: $request->user()->getKey(),
        ));

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function edit(User $user): Response
    {
        abort_unless(request()->user()->hasUserAdministrationAccess(), 403);
        abort_if($user->hasGlobalSuperAdminRole() && ! request()->user()->hasGlobalSuperAdminRole(), 403);

        return Inertia::render('Admin/Users/Edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        abort_unless(request()->user()->hasUserAdministrationAccess(), 403);
        abort_if($user->hasGlobalSuperAdminRole() && ! request()->user()->hasGlobalSuperAdminRole(), 403);
        $this->update->execute($user, $request->string('name')->toString(), $request->string('email')->toString(), $request->input('password'), $request->user()->getKey());

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_unless(request()->user()->hasUserAdministrationAccess(), 403);
        abort_if($user->hasGlobalSuperAdminRole() && ! request()->user()->hasGlobalSuperAdminRole(), 403);
        abort_if($user->is(request()->user()), 422, 'You cannot deactivate your own account.');
        $this->setStatus->execute($user, ! $user->is_active, request()->user()->getKey());

        return back()->with('status', 'User status updated.');
    }
}
