<?php

namespace App\Modules\PaymentGateways\Infrastructure\Jobs;

use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Application\UseCases\RunReconciliation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ReconcileGatewayAccountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $accountId, public ?int $productId = null) {}

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(GatewayAccountResolver $accounts, RunReconciliation $run): void
    {
        if ($this->productId === null) {
            return;
        }
        $account = $accounts->resolveAccountForProduct($this->productId, $this->accountId);
        $run->execute($account, $this->productId, now()->subDay(), now());
    }
}
