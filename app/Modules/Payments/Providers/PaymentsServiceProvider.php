<?php

namespace App\Modules\Payments\Providers;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\Notifications\Infrastructure\Services\EloquentOutboxWriter;
use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Infrastructure\Services\EloquentPaymentIntentRepository;
use Illuminate\Support\ServiceProvider;

final class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentIntentRepository::class, EloquentPaymentIntentRepository::class);
        $this->app->bind(OutboxWriter::class, EloquentOutboxWriter::class);
    }
}
