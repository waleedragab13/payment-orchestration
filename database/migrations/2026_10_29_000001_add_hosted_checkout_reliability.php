<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->string('provider_intention_id', 191)->nullable()->after('provider_checkout_reference');
            $table->string('provider_order_id', 191)->nullable()->after('provider_intention_id');
            $table->text('checkout_url_encrypted')->nullable()->after('checkout_url');
            $table->timestamp('provider_request_started_at')->nullable()->after('started_at');

            $table->unique(['payment_gateway_account_id', 'provider_intention_id'], 'attempt_intention_reference_unique');
            $table->unique(['payment_gateway_account_id', 'provider_order_id'], 'attempt_order_reference_unique');
            $table->index(['provider_order_id', 'currency_code'], 'attempt_provider_order_currency_index');
        });

        Schema::create('payment_checkout_idempotencies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedBigInteger('payment_intent_id');
            $table->string('client_scope', 191);
            $table->string('key', 191);
            $table->char('request_hash', 64);
            $table->string('status', 32)->default('processing');
            $table->unsignedBigInteger('payment_attempt_id')->nullable();
            $table->text('response_encrypted')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->char('lock_token', 64)->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('provider_request_started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('unknown_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'client_scope', 'key'], 'checkout_idempotency_scope_key_unique');
            $table->unique(['product_id', 'payment_intent_id', 'key'], 'checkout_idempotency_intent_key_unique');
            $table->index(['status', 'locked_until'], 'checkout_idempotency_recovery_index');
            $table->foreign(['product_id', 'payment_intent_id'], 'checkout_idempotency_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
            $table->foreign('payment_attempt_id')->references('id')->on('payment_attempts')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE payment_checkout_idempotencies ADD CONSTRAINT checkout_idempotency_status_check CHECK (status in ('processing', 'completed', 'unknown', 'failed'))");
        DB::statement('ALTER TABLE payment_checkout_idempotencies ADD CONSTRAINT checkout_idempotency_response_status_check CHECK (response_status is null or response_status between 100 and 599)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_checkout_idempotencies');

        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->dropUnique('attempt_intention_reference_unique');
            $table->dropUnique('attempt_order_reference_unique');
            $table->dropIndex('attempt_provider_order_currency_index');
            $table->dropColumn([
                'provider_intention_id',
                'provider_order_id',
                'checkout_url_encrypted',
                'provider_request_started_at',
            ]);
        });
    }
};
