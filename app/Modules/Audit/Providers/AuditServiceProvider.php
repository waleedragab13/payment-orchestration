<?php

namespace App\Modules\Audit\Providers;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Audit\Infrastructure\Services\EloquentAuditLogger;
use Illuminate\Support\ServiceProvider;

final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AuditLogger::class, EloquentAuditLogger::class);
    }
}
