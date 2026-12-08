<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AccessControl\Application\UseCases\CreateProductRole;
use App\Modules\AccessControl\Presentation\Http\Requests\StoreDirectoryRoleRequest;
use App\Modules\Products\Application\Services\ProductQueryService;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

final class RoleDirectoryController extends Controller
{
    public function __construct(
        private readonly ProductQueryService $products,
        private readonly CreateProductRole $create,
    ) {}

    public function index(): Response
    {
        $products = $this->products->forUser(request()->user());
        $roles = Role::query()
            ->whereIn('product_id', $products->modelKeys())
            ->orderBy('name')
            ->get(['id', 'product_id', 'name', 'guard_name']);

        return Inertia::render('Admin/Roles/Index', [
            'products' => $products->map(fn ($product): array => [
                'id' => $product->getKey(),
                'name' => $product->name,
                'code' => $product->code,
                'status' => $product->status,
                'roles' => $roles->where('product_id', $product->getKey())->values(),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        $products = $this->products->forUser(request()->user())
            ->filter(fn (Product $product): bool => $product->status === 'active' && $product->archived_at === null)
            ->values();

        return Inertia::render('Admin/Roles/Create', [
            'products' => $products->map(fn (Product $product): array => [
                'id' => $product->getKey(),
                'name' => $product->name,
                'code' => $product->code,
            ]),
        ]);
    }

    public function store(StoreDirectoryRoleRequest $request): RedirectResponse
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $this->authorize('update', $product);

        $this->create->execute($request->string('name')->toString(), 'web', $product->getKey());

        return redirect()->route('admin.products.roles.index', $product)->with('status', 'Role created.');
    }
}
