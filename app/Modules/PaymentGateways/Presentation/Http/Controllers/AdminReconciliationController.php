<?php

namespace App\Modules\PaymentGateways\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Application\UseCases\RecordProviderOnlyReconciliation;
use App\Modules\Payments\Application\UseCases\RunReconciliation;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\ReconciliationRunRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class AdminReconciliationController extends Controller
{
    public function __construct(private readonly GatewayAccountResolver $accounts, private readonly RunReconciliation $run, private readonly RecordProviderOnlyReconciliation $providerOnly) {}

    public function index(Product $product): Response
    {
        $this->authorizePermission($product, 'reconciliation.view');
        $runs = ReconciliationRunRecord::query()->where('product_id', $product->getKey())->latest('id')->paginate(25);

        $accounts = DB::table('product_payment_gateway_accounts')->join('payment_gateway_accounts', 'payment_gateway_accounts.id', '=', 'product_payment_gateway_accounts.payment_gateway_account_id')->join('payment_gateways', 'payment_gateways.id', '=', 'payment_gateway_accounts.payment_gateway_id')->where('product_payment_gateway_accounts.product_id', $product->getKey())->where('product_payment_gateway_accounts.status', 'active')->where('payment_gateway_accounts.status', 'active')->get(['payment_gateway_accounts.id', 'payment_gateway_accounts.merchant_reference', 'payment_gateways.code']);

        return Inertia::render('Admin/Reconciliation/Index', ['product' => $product->only(['id', 'name', 'code']), 'runs' => $runs, 'accounts' => $accounts]);
    }

    public function show(Product $product, string $publicId): Response
    {
        $this->authorizePermission($product, 'reconciliation.view');
        $run = ReconciliationRunRecord::query()->where('product_id', $product->getKey())->where('public_id', $publicId)->with('items')->firstOrFail();

        return Inertia::render('Admin/Reconciliation/Show', ['product' => $product->only(['id', 'name', 'code']), 'run' => $run]);
    }

    public function store(Product $product, Request $request): RedirectResponse
    {
        $this->authorizePermission($product, 'reconciliation.run');
        $data = $request->validate(['payment_gateway_account_id' => ['required', 'integer', 'exists:payment_gateway_accounts,id'], 'from' => ['required', 'date'], 'to' => ['required', 'date', 'after:from']]);
        $account = $this->accounts->resolveAccountForProduct($product->getKey(), (int) $data['payment_gateway_account_id']);
        $this->run->execute($account, $product->getKey(), new \DateTimeImmutable($data['from']), new \DateTimeImmutable($data['to']), $request->user()->getKey());

        return back()->with('status', 'Reconciliation completed.');
    }

    public function storeProviderOnly(Product $product, Request $request): RedirectResponse
    {
        $this->authorizePermission($product, 'reconciliation.run');
        $data = $request->validate([
            'payment_gateway_account_id' => ['required', 'integer', 'exists:payment_gateway_accounts,id'],
            'provider_transaction_reference' => ['required', 'string', 'max:191'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after:from'],
        ]);
        $account = $this->accounts->resolveAccountForProduct($product->getKey(), (int) $data['payment_gateway_account_id']);
        $this->providerOnly->execute($account, $product->getKey(), $data['provider_transaction_reference'], new \DateTimeImmutable($data['from']), new \DateTimeImmutable($data['to']), $request->user()->getKey());

        return back()->with('status', 'Provider-only reconciliation recorded.');
    }

    private function authorizePermission(Product $product, string $permission): void
    {
        abort_unless(request()->user()->hasProductPermission($product->getKey(), $permission), 403);
    }
}
