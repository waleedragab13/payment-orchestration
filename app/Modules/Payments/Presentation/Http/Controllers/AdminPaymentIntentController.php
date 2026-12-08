<?php

namespace App\Modules\Payments\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Application\UseCases\CancelPaymentIntent;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class AdminPaymentIntentController extends Controller
{
    public function __construct(private readonly CancelPaymentIntent $cancel) {}

    public function index(Product $product): Response
    {
        $this->authorize('view', $product);
        $intents = PaymentIntentRecord::query()->forProduct($product->getKey())->latest('id')->paginate(25)->through(fn (PaymentIntentRecord $intent): array => $intent->toPublicArray());

        return Inertia::render('Admin/Payments/Index', [
            'product' => $product->only(['id', 'name', 'code']),
            'intents' => $intents,
        ]);
    }

    public function show(Product $product, string $publicId): Response
    {
        $this->authorize('view', $product);
        $intent = PaymentIntentRecord::query()->forProduct($product->getKey())->where('public_id', $publicId)->with('attempts', 'statusHistory')->firstOrFail();

        return Inertia::render('Admin/Payments/Show', [
            'product' => $product->only(['id', 'name', 'code']),
            'intent' => $intent->toPublicArray() + [
                'attempts' => $intent->attempts->map(fn ($attempt): array => [
                    'public_id' => $attempt->public_id, 'attempt_number' => $attempt->attempt_number,
                    'status' => $attempt->status, 'amount' => $attempt->money()->amount,
                    'currency' => $attempt->currency_code, 'failure_message' => $attempt->failure_message,
                ])->values(),
                'status_history' => $intent->statusHistory->map(fn ($history): array => [
                    'from_status' => $history->from_status, 'to_status' => $history->to_status,
                    'source' => $history->source, 'created_at' => $history->created_at?->toISOString(),
                ])->values(),
            ],
        ]);
    }

    public function cancel(Product $product, string $publicId): RedirectResponse
    {
        abort_unless(request()->user()->hasProductPermission($product->getKey(), 'products.update'), 403);
        $this->cancel->execute($product->getKey(), $publicId, request()->header('X-Correlation-Id'));

        return back()->with('status', 'Payment intent cancelled.');
    }
}
