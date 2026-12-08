<?php

use App\Modules\Notifications\Infrastructure\Jobs\DispatchPendingOutboxDeliveriesJob;
use App\Modules\PaymentGateways\Infrastructure\Jobs\ReconcilePendingPaymentsJob;
use App\Modules\PaymentGateways\Infrastructure\Jobs\ScanStalePaymentAttemptsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job((new ScanStalePaymentAttemptsJob)->onQueue('payment-recovery'))->everyTenMinutes()->withoutOverlapping(10);
Schedule::job((new ReconcilePendingPaymentsJob)->onQueue('payment-recovery'))->everyFifteenMinutes()->withoutOverlapping(15);
Schedule::job((new DispatchPendingOutboxDeliveriesJob)->onQueue('outbound-webhooks'))->everyMinute()->withoutOverlapping(5);
