<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_intents', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('source_subdomain', 63);
            $table->string('external_reference', 191);
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status', 32)->default('created');
            $table->string('description', 500)->nullable();
            $table->json('customer')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'external_reference'], 'payment_product_external_reference_unique');
            $table->unique(['product_id', 'id'], 'payment_intents_product_id_unique');
            $table->index(['product_id', 'status', 'created_at']);
            $table->index(['product_id', 'source_subdomain', 'created_at'], 'payment_intents_product_subdomain_index');
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE payment_intents ADD CONSTRAINT payment_intents_amount_check CHECK (amount_minor > 0)');
        DB::statement("ALTER TABLE payment_intents ADD CONSTRAINT payment_intents_status_check CHECK (status in ('created', 'pending', 'processing', 'succeeded', 'failed', 'cancelled', 'expired', 'refunded', 'partially_refunded'))");

        Schema::create('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedBigInteger('payment_intent_id');
            $table->unsignedBigInteger('payment_gateway_account_id');
            $table->unsignedSmallInteger('attempt_number');
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status', 32)->default('initiated');
            $table->string('provider_checkout_reference', 191)->nullable();
            $table->string('provider_transaction_reference', 191)->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('failure_code', 100)->nullable();
            $table->text('failure_message')->nullable();
            $table->json('request_metadata')->nullable();
            $table->json('response_metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['payment_intent_id', 'attempt_number'], 'payment_attempt_number_unique');
            $table->unique(['payment_gateway_account_id', 'provider_checkout_reference'], 'attempt_checkout_reference_unique');
            $table->unique(['payment_gateway_account_id', 'provider_transaction_reference'], 'attempt_transaction_reference_unique');
            $table->index(['payment_gateway_account_id', 'status', 'created_at'], 'payment_attempts_gateway_status_index');
            $table->unique(['product_id', 'id'], 'payment_attempts_product_id_unique');
            $table->foreign(['product_id', 'payment_intent_id'], 'payment_attempt_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
            $table->foreign(['product_id', 'payment_gateway_account_id'], 'payment_attempt_gateway_fk')
                ->references(['product_id', 'payment_gateway_account_id'])
                ->on('product_payment_gateway_accounts')
                ->restrictOnDelete();
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE payment_attempts ADD CONSTRAINT payment_attempts_amount_check CHECK (amount_minor > 0)');
        DB::statement("ALTER TABLE payment_attempts ADD CONSTRAINT payment_attempts_status_check CHECK (status in ('initiated', 'pending', 'processing', 'succeeded', 'failed', 'cancelled', 'expired', 'unknown'))");

        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedBigInteger('payment_intent_id');
            $table->unsignedBigInteger('payment_attempt_id')->nullable();
            $table->unsignedBigInteger('payment_gateway_account_id');
            $table->string('transaction_type', 32)->default('capture');
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('provider_transaction_reference', 191);
            $table->timestamp('occurred_at');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['payment_gateway_account_id', 'provider_transaction_reference'], 'payment_transaction_provider_reference_unique');
            $table->unique(['product_id', 'id'], 'payment_transactions_product_id_unique');
            $table->index(['payment_intent_id', 'transaction_type', 'occurred_at'], 'payment_transactions_intent_type_time_index');
            $table->foreign(['product_id', 'payment_intent_id'], 'payment_transaction_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
            $table->foreign(['product_id', 'payment_attempt_id'], 'payment_transaction_attempt_fk')
                ->references(['product_id', 'id'])
                ->on('payment_attempts')
                ->restrictOnDelete();
            $table->foreign(['product_id', 'payment_gateway_account_id'], 'payment_transaction_gateway_fk')
                ->references(['product_id', 'payment_gateway_account_id'])
                ->on('product_payment_gateway_accounts')
                ->restrictOnDelete();
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE payment_transactions ADD CONSTRAINT payment_transactions_type_check CHECK (transaction_type in ('capture', 'adjustment'))");
        DB::statement('ALTER TABLE payment_transactions ADD CONSTRAINT payment_transactions_amount_check CHECK (amount_minor > 0)');

        Schema::create('payment_refunds', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedBigInteger('payment_intent_id');
            $table->unsignedBigInteger('payment_transaction_id');
            $table->unsignedBigInteger('payment_gateway_account_id');
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 191)->nullable();
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status', 32)->default('pending');
            $table->string('provider_refund_reference', 191)->nullable();
            $table->string('reason', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['payment_gateway_account_id', 'provider_refund_reference'], 'payment_refund_provider_reference_unique');
            $table->unique(['product_id', 'idempotency_key'], 'payment_refund_idempotency_unique');
            $table->unique(['product_id', 'id'], 'payment_refunds_product_id_unique');
            $table->index(['payment_intent_id', 'status', 'created_at']);
            $table->foreign(['product_id', 'payment_intent_id'], 'payment_refund_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
            $table->foreign(['product_id', 'payment_transaction_id'], 'payment_refund_transaction_fk')
                ->references(['product_id', 'id'])
                ->on('payment_transactions')
                ->restrictOnDelete();
            $table->foreign(['product_id', 'payment_gateway_account_id'], 'payment_refund_gateway_fk')
                ->references(['product_id', 'payment_gateway_account_id'])
                ->on('product_payment_gateway_accounts')
                ->restrictOnDelete();
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE payment_refunds ADD CONSTRAINT payment_refunds_amount_check CHECK (amount_minor > 0)');
        DB::statement("ALTER TABLE payment_refunds ADD CONSTRAINT payment_refunds_status_check CHECK (status in ('pending', 'processing', 'succeeded', 'failed'))");

        Schema::create('payment_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedBigInteger('payment_intent_id');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('source', 64);
            $table->string('correlation_id', 100)->nullable();
            $table->string('provider_event_id', 191)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payment_intent_id', 'created_at']);
            $table->index(['provider_event_id', 'source']);
            $table->foreign(['product_id', 'payment_intent_id'], 'payment_status_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_history');
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_attempts');
        Schema::dropIfExists('payment_intents');
    }
};
