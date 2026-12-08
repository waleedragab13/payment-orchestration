<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('key', 191);
            $table->char('request_hash', 64);
            $table->unsignedBigInteger('payment_intent_id')->nullable();
            $table->string('status', 32)->default('processing');
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_body')->nullable();
            $table->char('lock_token', 64)->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'key'], 'idempotency_product_key_unique');
            $table->index(['product_id', 'expires_at']);
            $table->index(['status', 'locked_until']);
            $table->foreign(['product_id', 'payment_intent_id'], 'idempotency_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
        });

        DB::statement("ALTER TABLE idempotency_keys ADD CONSTRAINT idempotency_status_check CHECK (status in ('processing', 'completed', 'failed', 'expired'))");
        DB::statement('ALTER TABLE idempotency_keys ADD CONSTRAINT idempotency_attempt_count_check CHECK (attempt_count >= 0)');

        Schema::create('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('payment_gateway_account_id')->constrained('payment_gateway_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('payment_intent_id')->nullable();
            $table->string('provider_event_id', 191)->nullable();
            $table->string('event_deduplication_key', 191);
            $table->string('deduplication_source', 32)->default('provider_event_id');
            $table->string('event_type', 100);
            $table->char('payload_hash', 64);
            $table->boolean('signature_verified')->default(false);
            $table->string('processing_status', 32)->default('received');
            $table->unsignedSmallInteger('processing_attempts')->default(0);
            $table->json('payload')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->unique(['payment_gateway_account_id', 'event_deduplication_key'], 'webhook_event_deduplication_unique');
            $table->index(['payment_intent_id', 'processing_status']);
            $table->index(['product_id', 'payment_intent_id']);
            $table->index(['payment_gateway_account_id', 'provider_event_id'], 'webhook_gateway_provider_event_index');
            $table->foreign(['product_id', 'payment_intent_id'], 'webhook_intent_fk')
                ->references(['product_id', 'id'])
                ->on('payment_intents')
                ->restrictOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE payment_webhook_events ADD CONSTRAINT webhook_processing_status_check CHECK (processing_status in ('received', 'verified', 'processing', 'processed', 'ignored', 'failed'))");
        DB::statement("ALTER TABLE payment_webhook_events ADD CONSTRAINT webhook_deduplication_source_check CHECK (deduplication_source in ('provider_event_id', 'payload_fingerprint'))");

        Schema::create('outbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->ulid('event_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('deduplication_key', 191)->unique();
            $table->string('aggregate_type', 100);
            $table->string('aggregate_id', 100);
            $table->string('event_type', 100);
            $table->json('payload');
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(12);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('dead_lettered_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'available_at']);
            $table->index(['product_id', 'event_type', 'created_at']);
        });

        DB::statement("ALTER TABLE outbox_messages ADD CONSTRAINT outbox_status_check CHECK (status in ('pending', 'processing', 'delivered', 'failed', 'dead_letter'))");
        DB::statement('ALTER TABLE outbox_messages ADD CONSTRAINT outbox_attempt_count_check CHECK (attempt_count <= max_attempts)');
        DB::statement('ALTER TABLE outbox_messages ADD CONSTRAINT outbox_max_attempts_check CHECK (max_attempts > 0)');

        Schema::create('inbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->string('source', 100);
            $table->string('message_id', 191);
            $table->char('payload_hash', 64);
            $table->string('status', 32)->default('received');
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['source', 'message_id'], 'inbox_source_message_unique');
            $table->index(['product_id', 'status']);
        });

        DB::statement("ALTER TABLE inbox_messages ADD CONSTRAINT inbox_status_check CHECK (status in ('received', 'processing', 'processed', 'ignored', 'failed'))");

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outbox_message_id')->constrained('outbox_messages')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('event_id', 26);
            $table->text('endpoint_url');
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(12);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_body_safe')->nullable();
            $table->text('last_error')->nullable();
            $table->string('failure_class', 64)->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['outbox_message_id', 'product_id'], 'webhook_delivery_message_product_unique');
            $table->index(['product_id', 'status', 'next_attempt_at'], 'webhook_delivery_retry_index');
        });

        DB::statement("ALTER TABLE webhook_deliveries ADD CONSTRAINT webhook_delivery_status_check CHECK (status in ('pending', 'processing', 'delivered', 'failed', 'dead_letter'))");
        DB::statement('ALTER TABLE webhook_deliveries ADD CONSTRAINT webhook_delivery_attempt_count_check CHECK (attempt_count <= max_attempts)');
        DB::statement('ALTER TABLE webhook_deliveries ADD CONSTRAINT webhook_delivery_max_attempts_check CHECK (max_attempts > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('inbox_messages');
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('idempotency_keys');
    }
};
