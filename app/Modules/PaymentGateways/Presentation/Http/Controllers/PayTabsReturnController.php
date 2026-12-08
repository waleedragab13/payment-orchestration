<?php

namespace App\Modules\PaymentGateways\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookVerifier;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PayTabsReturnController extends Controller
{
    public function __construct(
        private readonly GatewayAccountResolver $accounts,
        private readonly PayTabsWebhookVerifier $verifier,
    ) {}

    public function store(Request $request): Response
    {
        $payload = $request->all();
        $tranRef = (string) ($payload['tranRef'] ?? $payload['tran_ref'] ?? '');
        $cartId = (string) ($payload['cartId'] ?? $payload['cart_id'] ?? '');
        $attempt = PaymentAttemptRecord::query()
            ->where(function ($query) use ($tranRef, $cartId): void {
                $query->when($tranRef !== '', fn ($query) => $query->orWhere('provider_checkout_reference', $tranRef)->orWhere('provider_intention_id', $tranRef)->orWhere('provider_transaction_reference', $tranRef))
                    ->when($cartId !== '', fn ($query) => $query->orWhere('provider_order_id', $cartId));
            })
            ->first();

        $valid = false;
        if ($attempt !== null) {
            $account = $this->accounts->resolveAccountForProduct($attempt->product_id, $attempt->payment_gateway_account_id);
            $valid = $this->verifier->verifyReturn($payload, $account);
        }

        return response()->view('payments.paytabs-return', [
            'verified' => $valid,
            'status' => $valid ? (string) ($payload['respStatus'] ?? $payload['response_status'] ?? 'received') : 'unverified',
            'message' => $valid ? 'Payment response received. Final confirmation is handled by the server callback.' : 'The payment response could not be verified.',
        ]);
    }
}
