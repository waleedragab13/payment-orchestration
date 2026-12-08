<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('actor_type', 100)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->string('action', 160);
            $table->string('target_type', 160)->nullable();
            $table->string('target_id', 100)->nullable();
            $table->string('correlation_id', 100)->nullable();
            $table->string('request_id', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'action', 'created_at']);
            $table->index(['actor_type', 'actor_id', 'created_at']);
            $table->index(['target_type', 'target_id']);
            $table->index('correlation_id');
        });

        Schema::create('integration_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('payment_gateway_account_id')->nullable()->constrained('payment_gateway_accounts')->restrictOnDelete();
            $table->string('integration', 100);
            $table->string('direction', 16);
            $table->string('event_type', 100)->nullable();
            $table->string('correlation_id', 100)->nullable();
            $table->string('status', 32);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('request_safe')->nullable();
            $table->json('response_safe')->nullable();
            $table->string('error_code', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['integration', 'status', 'created_at']);
            $table->index(['product_id', 'created_at']);
            $table->index('correlation_id');
        });

        DB::statement("ALTER TABLE integration_logs ADD CONSTRAINT integration_logs_direction_check CHECK (direction in ('inbound', 'outbound'))");

        Schema::create('reconciliation_runs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('payment_gateway_account_id')->constrained('payment_gateway_accounts')->restrictOnDelete();
            $table->foreignId('initiated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('pending');
            $table->timestamp('period_started_at');
            $table->timestamp('period_ended_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('items_total')->default(0);
            $table->unsignedInteger('items_resolved')->default(0);
            $table->unsignedInteger('items_unresolved')->default(0);
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->index(['payment_gateway_account_id', 'status', 'created_at'], 'reconciliation_gateway_status_index');
        });

        DB::statement("ALTER TABLE reconciliation_runs ADD CONSTRAINT reconciliation_runs_status_check CHECK (status in ('pending', 'running', 'completed', 'failed'))");

        Schema::create('reconciliation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reconciliation_run_id')->constrained('reconciliation_runs')->restrictOnDelete();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('payment_intent_id')->nullable();
            $table->unsignedBigInteger('payment_attempt_id')->nullable();
            $table->bigInteger('expected_amount_minor')->nullable();
            $table->bigInteger('actual_amount_minor')->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('provider_status', 100)->nullable();
            $table->string('provider_reference', 191)->nullable();
            $table->string('provider_transaction_type', 64)->nullable();
            $table->timestamp('provider_occurred_at')->nullable();
            $table->string('resolution', 32)->default('unresolved');
            $table->json('details')->nullable();
            $table->timestamps();

            $table->unique(['reconciliation_run_id', 'payment_intent_id'], 'reconciliation_payment_unique');
            $table->unique(['reconciliation_run_id', 'provider_reference'], 'reconciliation_provider_reference_unique');
            $table->index(['resolution', 'created_at']);
            $table->index(['product_id', 'payment_intent_id']);
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
            $table->foreign(['product_id', 'payment_intent_id'], 'reconciliation_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
            $table->foreign(['product_id', 'payment_attempt_id'], 'reconciliation_attempt_fk')
                ->references(['product_id', 'id'])
                ->on('payment_attempts')
                ->restrictOnDelete();
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE reconciliation_items ADD CONSTRAINT reconciliation_resolution_check CHECK (resolution in ('unresolved', 'matched', 'provider_only', 'local_only', 'conflict'))");
        DB::statement('ALTER TABLE reconciliation_items ADD CONSTRAINT reconciliation_identity_check CHECK (payment_intent_id is not null or provider_reference is not null)');
        DB::statement('ALTER TABLE reconciliation_items ADD CONSTRAINT reconciliation_expected_amount_check CHECK (expected_amount_minor is null or expected_amount_minor >= 0)');
        DB::statement('ALTER TABLE reconciliation_items ADD CONSTRAINT reconciliation_actual_amount_check CHECK (actual_amount_minor is null or actual_amount_minor >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_items');
        Schema::dropIfExists('reconciliation_runs');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('audit_logs');
    }
};
