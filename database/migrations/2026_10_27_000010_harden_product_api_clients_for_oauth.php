<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_api_clients', function (Blueprint $table): void {
            $table->timestamp('disabled_at')->nullable()->after('revoked_at');
            $table->timestamp('last_rotated_at')->nullable()->after('last_used_at');
            $table->unsignedSmallInteger('credential_version')->default(1)->after('last_rotated_at');
            $table->index(['oauth_client_id', 'status']);
            $table->index(['product_id', 'status', 'revoked_at']);
        });

        DB::statement('ALTER TABLE product_api_clients DROP CHECK product_api_clients_status_check');
        DB::statement("ALTER TABLE product_api_clients ADD CONSTRAINT product_api_clients_status_check CHECK (status in ('active', 'disabled', 'revoked', 'expired'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE product_api_clients DROP CHECK product_api_clients_status_check');
        DB::statement("ALTER TABLE product_api_clients ADD CONSTRAINT product_api_clients_status_check CHECK (status in ('active', 'revoked', 'expired'))");

        Schema::table('product_api_clients', function (Blueprint $table): void {
            $table->dropIndex(['oauth_client_id', 'status']);
            $table->dropIndex(['product_id', 'status', 'revoked_at']);
            $table->dropColumn(['disabled_at', 'last_rotated_at', 'credential_version']);
        });
    }
};
