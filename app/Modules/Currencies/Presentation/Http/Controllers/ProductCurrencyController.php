<?php

namespace App\Modules\Currencies\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ProductCurrencyController extends Controller
{
    public function index(Product $product): Response
    {
        $this->authorizePermission($product, 'products.view');

        $assignedCodes = DB::table('product_currencies')
            ->where('product_id', $product->getKey())
            ->pluck('currency_code')
            ->map(fn (mixed $code): string => (string) $code)
            ->values();

        return Inertia::render('Admin/Products/Currencies', [
            'product' => $product->only(['id', 'name', 'code']),
            'assignedCurrencies' => DB::table('currencies')
                ->whereIn('code', $assignedCodes)
                ->orderBy('code')
                ->get(['code', 'name', 'symbol', 'minor_units', 'is_active']),
            'availableCurrencies' => DB::table('currencies')
                ->where('is_active', true)
                ->whereNotIn('code', $assignedCodes)
                ->orderBy('code')
                ->get(['code', 'name', 'symbol', 'minor_units']),
        ]);
    }

    public function store(Product $product, Request $request): RedirectResponse
    {
        $this->authorizePermission($product, 'products.update');
        $data = $request->validate([
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/', Rule::exists('currencies', 'code')->where('is_active', true)],
        ]);

        DB::table('product_currencies')->insertOrIgnore([
            'product_id' => $product->getKey(),
            'currency_code' => $data['currency'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', sprintf('%s is now enabled for %s.', $data['currency'], $product->name));
    }

    public function destroy(Product $product, string $currency): RedirectResponse
    {
        $this->authorizePermission($product, 'products.update');
        abort_unless((bool) preg_match('/^[A-Z]{3}$/', $currency), 404);

        DB::table('product_currencies')
            ->where('product_id', $product->getKey())
            ->where('currency_code', $currency)
            ->delete();

        return back()->with('status', sprintf('%s was removed from %s.', $currency, $product->name));
    }

    private function authorizePermission(Product $product, string $permission): void
    {
        abort_unless(request()->user()->hasProductPermission($product->getKey(), $permission), 403);
    }
}
