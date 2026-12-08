<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AccessControl\Application\UseCases\AssignProductRole;
use App\Modules\AccessControl\Application\UseCases\GrantProductAccess;
use App\Modules\AccessControl\Domain\Services\ProductContext;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

final class MembershipController extends Controller
{
    public function __construct(
        private readonly GrantProductAccess $grantAccess,
        private readonly AssignProductRole $assignRole,
        private readonly ProductContext $context,
    ) {}

    public function index(Product $product): Response
    {
        $this->authorize('view', $product);
        abort_unless(request()->user()->hasProductPermission($this->context->requireId(), 'roles.assign'), 403);

        return Inertia::render('Admin/Products/Memberships', [
            'product' => $product,
            'allUsers' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'users' => User::query()->whereHas('products', fn ($query) => $query->where('products.id', $product->getKey()))->orderBy('name')->get(),
            'roles' => Role::query()->where('product_id', $this->context->requireId())->orderBy('name')->get(),
        ]);
    }

    public function grant(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $this->grantAccess->execute(User::findOrFail($data['user_id']), $product, $request->user()->getKey());

        return back()->with('status', 'Membership granted.');
    }

    public function assignRole(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);
        $role = Role::query()->whereKey($data['role_id'])->where('product_id', $product->getKey())->firstOrFail();
        $this->assignRole->execute(User::findOrFail($data['user_id']), $product, $role, $request->user()->getKey());

        return back()->with('status', 'Role assigned.');
    }
}
