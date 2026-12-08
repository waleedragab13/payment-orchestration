<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 64)->unique();
            $table->string('name', 160);
            $table->string('status', 32)->default('active');
            $table->json('capabilities')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

        });

        DB::statement("ALTER TABLE payment_gateways ADD CONSTRAINT payment_gateways_status_check CHECK (status in ('active', 'inactive'))");

        Schema::create('payment_gateway_accounts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('payment_gateway_id')->constrained('payment_gateways')->restrictOnDelete();
            $table->string('merchant_reference', 191);
            $table->string('environment', 32);
            $table->string('status', 32)->default('active');
            $table->text('credentials_encrypted')->nullable();
            $table->string('secret_reference', 255)->nullable();
            $table->text('configuration_encrypted')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['payment_gateway_id', 'merchant_reference', 'environment'], 'gateway_account_reference_unique');
            $table->index(['payment_gateway_id', 'environment', 'status'], 'gateway_account_environment_status_index');
        });

        DB::statement("ALTER TABLE payment_gateway_accounts ADD CONSTRAINT gateway_accounts_environment_check CHECK (environment in ('sandbox', 'production'))");
        DB::statement("ALTER TABLE payment_gateway_accounts ADD CONSTRAINT gateway_accounts_status_check CHECK (status in ('active', 'inactive', 'suspended'))");

        Schema::create('gateway_account_currencies', function (Blueprint $table): void {
            $table->foreignId('payment_gateway_account_id')->constrained('payment_gateway_accounts')->restrictOnDelete();
            $table->char('currency_code', 3);
            $table->timestamps();

            $table->primary(['payment_gateway_account_id', 'currency_code']);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        Schema::create('product_payment_gateway_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('payment_gateway_account_id')
                ->constrained('payment_gateway_accounts', 'id', 'product_gateway_account_fk')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('routing_priority')->default(100);
            $table->boolean('is_default')->default(false);
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique(['product_id', 'payment_gateway_account_id'], 'product_gateway_account_unique');
            $table->index(['product_id', 'status', 'routing_priority'], 'product_gateway_routing_index');
        });

        DB::statement("ALTER TABLE product_payment_gateway_accounts ADD CONSTRAINT product_gateway_accounts_status_check CHECK (status in ('active', 'inactive'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('product_payment_gateway_accounts');
        Schema::dropIfExists('gateway_account_currencies');
        Schema::dropIfExists('payment_gateway_accounts');
        Schema::dropIfExists('payment_gateways');
    }
};
