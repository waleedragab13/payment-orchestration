<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_api_clients', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('oauth_client_id', 100)->unique();
            $table->string('name', 160);
            $table->json('scopes')->nullable();
            $table->string('status', 32)->default('active');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'status']);
        });

        DB::statement("ALTER TABLE product_api_clients ADD CONSTRAINT product_api_clients_status_check CHECK (status in ('active', 'revoked', 'expired'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('product_api_clients');
    }
};
