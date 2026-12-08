<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $existing = collect(DB::select('SHOW INDEX FROM webhook_deliveries'))->pluck('Key_name')->unique();
        if (! $existing->contains('webhook_delivery_product_index')) {
            DB::statement('ALTER TABLE webhook_deliveries ADD INDEX webhook_delivery_product_index (product_id)');
        }
        if (! $existing->contains('webhook_delivery_outbox_index')) {
            DB::statement('ALTER TABLE webhook_deliveries ADD INDEX webhook_delivery_outbox_index (outbox_message_id)');
        }
        if ($existing->contains('webhook_delivery_message_product_unique')) {
            DB::statement('ALTER TABLE webhook_deliveries DROP INDEX webhook_delivery_message_product_unique');
        }
        $column = DB::selectOne("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'webhook_deliveries' AND COLUMN_NAME = 'endpoint_url'");
        if (($column->DATA_TYPE ?? null) === 'text') {
            DB::statement('ALTER TABLE webhook_deliveries MODIFY endpoint_url VARCHAR(2048) NOT NULL');
        }
        $columns = collect(DB::select("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'webhook_deliveries'"))->pluck('COLUMN_NAME');
        if (! $columns->contains('endpoint_hash')) {
            DB::statement('ALTER TABLE webhook_deliveries ADD COLUMN endpoint_hash CHAR(64) NULL AFTER endpoint_url');
            DB::statement('UPDATE webhook_deliveries SET endpoint_hash = SHA2(endpoint_url, 256) WHERE endpoint_hash IS NULL');
            DB::statement('ALTER TABLE webhook_deliveries MODIFY endpoint_hash CHAR(64) NOT NULL');
        }
        $existing = collect(DB::select('SHOW INDEX FROM webhook_deliveries'))->pluck('Key_name')->unique();
        if (! $existing->contains('webhook_delivery_message_product_endpoint_unique')) {
            DB::statement('ALTER TABLE webhook_deliveries ADD UNIQUE INDEX webhook_delivery_message_product_endpoint_unique (outbox_message_id, product_id, endpoint_hash)');
        }
    }

    public function down(): void
    {
        $existing = collect(DB::select('SHOW INDEX FROM webhook_deliveries'))->pluck('Key_name')->unique();
        if ($existing->contains('webhook_delivery_message_product_endpoint_unique')) {
            DB::statement('ALTER TABLE webhook_deliveries DROP INDEX webhook_delivery_message_product_endpoint_unique');
        }
        if (! $existing->contains('webhook_delivery_message_product_unique')) {
            DB::statement('ALTER TABLE webhook_deliveries ADD UNIQUE INDEX webhook_delivery_message_product_unique (outbox_message_id, product_id)');
        }
        if ($existing->contains('webhook_delivery_product_index')) {
            DB::statement('ALTER TABLE webhook_deliveries DROP INDEX webhook_delivery_product_index');
        }
        if ($existing->contains('webhook_delivery_outbox_index')) {
            DB::statement('ALTER TABLE webhook_deliveries DROP INDEX webhook_delivery_outbox_index');
        }
        $existingColumns = collect(DB::select("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'webhook_deliveries'"))->pluck('COLUMN_NAME');
        if ($existingColumns->contains('endpoint_hash')) {
            DB::statement('ALTER TABLE webhook_deliveries DROP COLUMN endpoint_hash');
        }
        DB::statement('ALTER TABLE webhook_deliveries MODIFY endpoint_url TEXT NOT NULL');
    }
};
