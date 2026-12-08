<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('idempotency_keys', 'client_scope')) {
            Schema::table('idempotency_keys', function (Blueprint $table): void {
                $table->string('client_scope', 191)->default('legacy')->after('product_id');
            });

            Schema::table('idempotency_keys', function (Blueprint $table): void {
                $table->dropUnique('idempotency_product_key_unique');
                $table->unique(['product_id', 'client_scope', 'key'], 'idempotency_product_client_key_unique');
                $table->index(['product_id', 'client_scope', 'expires_at'], 'idempotency_product_client_expiry_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('idempotency_keys', 'client_scope')) {
            Schema::table('idempotency_keys', function (Blueprint $table): void {
                $table->dropUnique('idempotency_product_client_key_unique');
                $table->dropIndex('idempotency_product_client_expiry_index');
                $table->unique(['product_id', 'key'], 'idempotency_product_key_unique');
                $table->dropColumn('client_scope');
            });
        }

    }
};
