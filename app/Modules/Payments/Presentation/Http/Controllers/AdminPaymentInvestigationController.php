<?php

namespace App\Modules\Payments\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PaymentGateways\Infrastructure\Jobs\RecoverUncertainPaymentsJob;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentWebhookEventRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class AdminPaymentInvestigationController extends Controller
{
    public function index(Product $product, Request $request): Response
    {
        abort_unless($request->user()->hasProductPermission($product->getKey(), 'payments.investigate'), 403);
        $search = trim($request->string('search')->toString());
        $intents = PaymentIntentRecord::query()->where('product_id', $product->getKey())
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('public_id', $search)->orWhere('external_reference', $search)->orWhereHas('attempts', fn ($attempts) => $attempts->where('provider_transaction_reference', $search)->orWhere('provider_order_id', $search));
                });
            })->with('attempts')->latest('id')->paginate(25)->withQueryString();

        return Inertia::render('Admin/Investigations/Index', ['product' => $product->only(['id', 'name', 'code']), 'search' => $search, 'intents' => $intents]);
    }

    public function show(Product $product, string $publicId): Response
    {
        abort_unless(request()->user()->hasProductPermission($product->getKey(), 'payments.investigate'), 403);
        $intent = PaymentIntentRecord::query()->where('product_id', $product->getKey())->where('public_id', $publicId)->with('attempts', 'statusHistory')->firstOrFail();
        $events = PaymentWebhookEventRecord::query()->where('payment_intent_id', $intent->getKey())->latest('id')->get(['id', 'public_id', 'provider_event_id', 'processing_status', 'signature_verified', 'event_type', 'last_error', 'created_at', 'processed_at']);
        $transactions = DB::table('payment_transactions')->where('product_id', $product->getKey())->where('payment_intent_id', $intent->getKey())->orderByDesc('id')->get();

        return Inertia::render('Admin/Investigations/Show', ['product' => $product->only(['id', 'name', 'code']), 'intent' => $intent->toPublicArray(), 'attempts' => $intent->attempts, 'status_history' => $intent->statusHistory, 'webhooks' => $events, 'transactions' => $transactions]);
    }

    public function inquire(Product $product, string $publicId, int $attempt, Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasProductPermission($product->getKey(), 'payments.investigate'), 403);
        $record = PaymentIntentRecord::query()->where('product_id', $product->getKey())->where('public_id', $publicId)->firstOrFail();
        $paymentAttempt = $record->attempts()->whereKey($attempt)->whereIn('status', ['initiated', 'pending', 'processing', 'unknown'])->firstOrFail();
        abort_if($paymentAttempt->provider_transaction_reference === null, 422, 'This attempt has no trustworthy provider transaction reference.');

        RecoverUncertainPaymentsJob::dispatch($paymentAttempt->getKey())->onQueue('payment-recovery');

        return back()->with('status', 'Provider status inquiry queued for the selected attempt.');
    }
}
