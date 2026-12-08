<?php

namespace App\Modules\Products\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Application\DTOs\CreateProductData;
use App\Modules\Products\Application\Services\ProductQueryService;
use App\Modules\Products\Application\UseCases\ArchiveProduct;
use App\Modules\Products\Application\UseCases\CreateProduct;
use App\Modules\Products\Application\UseCases\UpdateProduct;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use App\Modules\Products\Presentation\Http\Requests\StoreProductRequest;
use App\Modules\Products\Presentation\Http\Requests\UpdateProductRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ProductController extends Controller
{
    public function __construct(
        private readonly ProductQueryService $query,
        private readonly CreateProduct $create,
        private readonly UpdateProduct $update,
        private readonly ArchiveProduct $archive,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $user = request()->user();

        return Inertia::render('Admin/Products/Index', [
            'canCreate' => $user->can('create', Product::class),
            'products' => $this->query->forUser($user)->map(fn (Product $product): array => [
                'id' => $product->getKey(),
                'name' => $product->name,
                'code' => $product->code,
                'description' => $product->description,
                'status' => $product->status,
                'canEdit' => $user->can('update', $product),
                'canArchive' => $user->can('archive', $product),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('Admin/Products/Create');
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->create->execute(new CreateProductData(
            $request->string('name')->toString(),
            $request->string('code')->toString(),
            $request->input('description'),
        ));
        $this->audit->record('product.created', 'product', (string) $product->getKey(), $product->getKey(), [], $request->user()->getKey());

        return redirect()->route('admin.products.index')->with('status', 'Product created.');
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('Admin/Products/Edit', compact('product'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $this->update->execute($product, $request->string('name')->toString(), $request->string('code')->toString(), $request->input('description'));
        $this->audit->record('product.updated', 'product', (string) $product->getKey(), $product->getKey(), [], $request->user()->getKey());

        return redirect()->route('admin.products.index')->with('status', 'Product updated.');
    }

    public function archive(Product $product): RedirectResponse
    {
        $this->authorize('archive', $product);
        $this->archive->execute($product);
        $this->audit->record('product.archived', 'product', (string) $product->getKey(), $product->getKey(), [], request()->user()->getKey());

        return back()->with('status', 'Product archived.');
    }
}
