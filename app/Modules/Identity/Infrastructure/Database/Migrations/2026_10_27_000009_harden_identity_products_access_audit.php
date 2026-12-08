<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('public_id')->unique('users_public_id_unique')->after('id');
            $table->boolean('is_active')->default(true)->index('users_is_active_index')->after('password');
            $table->text('two_factor_secret')->nullable()->after('is_active');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });

        Schema::table('user_product_access', function (Blueprint $table): void {
            $table->foreignId('assigned_by')->nullable()->after('product_id');
            $table->index(['product_id', 'user_id'], 'user_product_access_product_user_index');
            $table->foreign('assigned_by', 'user_product_access_assigned_by_fk')
                ->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('subject_type', 191)->nullable()->after('action');
            $table->string('subject_id', 191)->nullable()->after('subject_type');
            $table->index(['subject_type', 'subject_id'], 'audit_logs_subject_index');
            $table->foreign('actor_id', 'audit_logs_actor_fk')
                ->references('id')->on('users')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE products MODIFY name VARCHAR(150) NOT NULL');
        DB::statement('ALTER TABLE products MODIFY code VARCHAR(50) NOT NULL');
        DB::statement('ALTER TABLE products ADD INDEX products_status_index (status)');
        DB::statement('ALTER TABLE products ADD INDEX products_archived_at_index (archived_at)');
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropForeign('audit_logs_actor_fk');
            $table->dropIndex('audit_logs_subject_index');
            $table->dropColumn(['subject_type', 'subject_id']);
        });

        Schema::table('user_product_access', function (Blueprint $table): void {
            $table->dropForeign('user_product_access_assigned_by_fk');
            $table->dropIndex('user_product_access_product_user_index');
            $table->dropColumn('assigned_by');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_public_id_unique');
            $table->dropIndex('users_is_active_index');
            $table->dropColumn(['public_id', 'is_active', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);
        });
    }
};
