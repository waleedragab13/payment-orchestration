<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_gateway_accounts', function (Blueprint $table): void {
            $table->string('display_name', 160)->nullable()->after('public_id');
            $table->string('provider_account_identifier', 191)->nullable()->after('display_name');
            $table->string('region', 32)->nullable()->after('environment');
            $table->text('previous_credentials_encrypted')->nullable()->after('credentials_encrypted');
            $table->timestamp('previous_credentials_expires_at')->nullable()->after('previous_credentials_encrypted');
            $table->index(['provider_account_identifier', 'environment'], 'gateway_account_provider_identifier_index');
        });
    }

    public function down(): void
    {
        Schema::table('payment_gateway_accounts', function (Blueprint $table): void {
            $table->dropIndex('gateway_account_provider_identifier_index');
            $table->dropColumn([
                'display_name',
                'provider_account_identifier',
                'region',
                'previous_credentials_encrypted',
                'previous_credentials_expires_at',
            ]);
        });
    }
};
