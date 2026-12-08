<?php

namespace App\Modules\PaymentGateways\Infrastructure\Jobs;

use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Application\UseCases\RecoverUncertainPayment;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class RecoverUncertainPaymentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $attemptId) {}

    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(GatewayAccountResolver $accounts, GatewayRegistry $gateways, RecoverUncertainPayment $recover): void
    {
        $attempt = PaymentAttemptRecord::query()->find($this->attemptId);
        if ($attempt === null || ! in_array($attempt->status, ['initiated', 'pending', 'processing', 'unknown'], true) || $attempt->provider_transaction_reference === null) {
            return;
        }

        $account = $accounts->resolveAccountForProduct($attempt->product_id, $attempt->payment_gateway_account_id);
        $evidence = $gateways->statusInquiry($account->gatewayCode)->inquire($account, new ProviderStatusInquiryRequest(transactionId: $attempt->provider_transaction_reference, orderId: $attempt->provider_order_id, merchantOrderId: $attempt->provider_order_id ?? $attempt->public_id));
        if ($evidence->status === 'pending') {
            return;
        }
        $recover->execute($attempt->getKey(), $account, $evidence);
    }
}
