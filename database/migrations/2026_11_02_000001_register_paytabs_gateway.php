<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payment_gateways')->updateOrInsert(
            ['code' => 'paytabs'],
            [
                'public_id' => (string) Str::ulid(),
                'name' => 'PayTabs',
                'status' => 'active',
                'capabilities' => json_encode(['hosted_checkout', 'webhooks', 'status_inquiry']),
                'metadata' => json_encode(['regional_endpoints' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        // Catalog rows are retained after deployment; account and payment
        // history must never be removed by a rollback.
    }
};
