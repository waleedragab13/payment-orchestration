<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Products\Application\Services\ProductQueryService;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProductContextController extends Controller
{
    public function __construct(private readonly ProductQueryService $products) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Context/Index', [
            'products' => $this->products->forUser(request()->user()),
            'activeProductId' => request()->session()->get('active_product_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        abort_unless($request->user()->canAccessProduct((int) $data['product_id']), 403);

        $product = Product::findOrFail($data['product_id']);
        abort_if($product->isArchived(), 422, 'Archived products cannot be selected.');
        $request->session()->put('active_product_id', $product->getKey());

        return redirect()->route('dashboard');
    }
}
