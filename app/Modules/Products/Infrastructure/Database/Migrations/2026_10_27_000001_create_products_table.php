<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name', 160);
            $table->string('code', 64)->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active');
            $table->json('allowed_callback_urls')->nullable();
            $table->text('webhook_signing_secret_encrypted')->nullable();
            $table->unsignedSmallInteger('webhook_secret_version')->default(1);
            $table->json('metadata')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'archived_at']);
        });

        DB::statement("ALTER TABLE products ADD CONSTRAINT products_status_check CHECK (status in ('active', 'suspended', 'archived'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
