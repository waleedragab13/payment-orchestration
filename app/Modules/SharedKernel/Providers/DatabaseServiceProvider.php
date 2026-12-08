<?php

namespace App\Modules\SharedKernel\Providers;

use Illuminate\Support\ServiceProvider;

final class DatabaseServiceProvider extends ServiceProvider
{
    // Migrations are intentionally centralized in database/migrations.
    // Module paths remain documented in config/modules.php for ownership
    // tracking, but are not loaded to prevent duplicate migration discovery.
}
