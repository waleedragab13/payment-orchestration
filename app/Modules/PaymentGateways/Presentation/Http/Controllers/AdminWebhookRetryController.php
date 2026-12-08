<?php

namespace App\Modules\PaymentGateways\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PaymentGateways\Application\UseCases\ProcessVerifiedPaymentWebhook;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentWebhookEventRecord;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdminWebhookRetryController extends Controller
{
    public function __construct(
        private readonly GatewayAccountResolver $accounts,
        private readonly GatewayRegistry $gateways,
        private readonly ProcessVerifiedPaymentWebhook $processor,
    ) {}

    public function __invoke(Product $product, int $event, Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasProductPermission($product->getKey(), 'webhooks.retry'), 403);

        $webhook = PaymentWebhookEventRecord::query()
            ->whereKey($event)
            ->where('product_id', $product->getKey())
            ->where('signature_verified', true)
            ->whereIn('processing_status', ['failed', 'verified'])
            ->firstOrFail();

        $account = $this->accounts->resolveAccountForProduct($product->getKey(), (int) $webhook->payment_gateway_account_id);
        $data = $this->gateways->webhookPayloadMapper($account->gatewayCode)->map($webhook->payload ?? [], $account);
        $status = $this->processor->execute($webhook, $account, $data);

        return back()->with('status', 'Webhook retry completed: '.$status.'.');
    }
}
