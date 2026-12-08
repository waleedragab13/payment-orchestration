<?php

namespace App\Modules\PaymentGateways\Infrastructure\Jobs;

use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ReconcilePendingPaymentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(): void
    {
        PaymentAttemptRecord::query()
            ->whereIn('status', ['pending', 'processing', 'unknown'])
            ->where('updated_at', '<', now()->subMinutes(15))
            ->orderBy('id')
            ->limit(100)
            ->get(['id'])
            ->each(fn (PaymentAttemptRecord $attempt) => RecoverUncertainPaymentsJob::dispatch($attempt->getKey())->onQueue('payment-recovery'));
    }
}
