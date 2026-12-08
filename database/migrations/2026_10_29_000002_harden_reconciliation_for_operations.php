<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reconciliation_runs', 'product_id')) {
            Schema::table('reconciliation_runs', fn (Blueprint $table) => $table->foreignId('product_id')->nullable()->after('payment_gateway_account_id'));
        }
        foreach ([
            'items_checked' => fn (Blueprint $table) => $table->unsignedInteger('items_checked')->default(0)->after('items_total'),
            'items_matched' => fn (Blueprint $table) => $table->unsignedInteger('items_matched')->default(0)->after('items_resolved'),
            'items_mismatched' => fn (Blueprint $table) => $table->unsignedInteger('items_mismatched')->default(0)->after('items_matched'),
        ] as $column => $definition) {
            if (! Schema::hasColumn('reconciliation_runs', $column)) {
                Schema::table('reconciliation_runs', $definition);
            }
        }
        if (! $this->hasConstraint('reconciliation_runs', 'reconciliation_runs_product_id_foreign')) {
            Schema::table('reconciliation_runs', fn (Blueprint $table) => $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete());
        }
        if (! $this->hasIndex('reconciliation_runs', 'reconciliation_product_status_index')) {
            Schema::table('reconciliation_runs', fn (Blueprint $table) => $table->index(['product_id', 'status', 'created_at'], 'reconciliation_product_status_index'));
        }

        foreach ([
            'local_status' => fn (Blueprint $table) => $table->string('local_status', 32)->nullable()->after('payment_attempt_id'),
            'provider_amount' => fn (Blueprint $table) => $table->decimal('provider_amount', 19, 4)->nullable()->after('actual_amount'),
            'provider_currency_code' => fn (Blueprint $table) => $table->char('provider_currency_code', 3)->nullable()->after('currency_code'),
            'classification' => fn (Blueprint $table) => $table->string('classification', 64)->nullable()->after('provider_transaction_type'),
            'evidence' => fn (Blueprint $table) => $table->json('evidence')->nullable()->after('details'),
            'resolved_by_user_id' => fn (Blueprint $table) => $table->foreignId('resolved_by_user_id')->nullable()->after('resolution'),
            'resolved_at' => fn (Blueprint $table) => $table->timestamp('resolved_at')->nullable()->after('resolved_by_user_id'),
        ] as $column => $definition) {
            if (! Schema::hasColumn('reconciliation_items', $column)) {
                Schema::table('reconciliation_items', $definition);
            }
        }
        if (! $this->hasConstraint('reconciliation_items', 'reconciliation_items_resolved_by_user_id_foreign')) {
            Schema::table('reconciliation_items', fn (Blueprint $table) => $table->foreign('resolved_by_user_id')->references('id')->on('users')->restrictOnDelete());
        }
        if (! $this->hasConstraint('reconciliation_items', 'reconciliation_items_provider_currency_code_foreign')) {
            Schema::table('reconciliation_items', fn (Blueprint $table) => $table->foreign('provider_currency_code')->references('code')->on('currencies')->restrictOnDelete());
        }
        if (! $this->hasIndex('reconciliation_items', 'reconciliation_classification_index')) {
            Schema::table('reconciliation_items', fn (Blueprint $table) => $table->index(['classification', 'resolution', 'created_at'], 'reconciliation_classification_index'));
        }
        if (! $this->hasIndex('reconciliation_items', 'reconciliation_provider_lookup_index')) {
            Schema::table('reconciliation_items', fn (Blueprint $table) => $table->index(['provider_reference', 'provider_currency_code'], 'reconciliation_provider_lookup_index'));
        }
        if (! $this->hasConstraint('reconciliation_items', 'reconciliation_classification_check')) {
            DB::statement("ALTER TABLE reconciliation_items ADD CONSTRAINT reconciliation_classification_check CHECK (classification is null or classification in ('MATCHED', 'PROVIDER_SUCCEEDED_LOCAL_PENDING', 'PROVIDER_FAILED_LOCAL_PENDING', 'LOCAL_SUCCEEDED_PROVIDER_NOT_CONFIRMED', 'AMOUNT_MISMATCH', 'CURRENCY_MISMATCH', 'MERCHANT_ACCOUNT_MISMATCH', 'DUPLICATE_PROVIDER_TRANSACTION', 'MISSING_PROVIDER_TRANSACTION', 'UNKNOWN_PROVIDER_STATUS'))");
        }
        if (! $this->hasConstraint('reconciliation_items', 'reconciliation_provider_amount_check')) {
            DB::statement('ALTER TABLE reconciliation_items ADD CONSTRAINT reconciliation_provider_amount_check CHECK (provider_amount is null or provider_amount >= 0)');
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(DB::select('SHOW INDEX FROM '.$table))->contains(fn (object $row): bool => $row->Key_name === $index);
    }

    private function hasConstraint(string $table, string $constraint): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')->where('CONSTRAINT_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->where('CONSTRAINT_NAME', $constraint)->exists();
    }

    public function down(): void
    {
        Schema::table('reconciliation_items', function (Blueprint $table): void {
            $table->dropForeign(['provider_currency_code']);
            $table->dropForeign(['resolved_by_user_id']);
            $table->dropIndex('reconciliation_classification_index');
            $table->dropIndex('reconciliation_provider_lookup_index');
            $table->dropColumn(['local_status', 'provider_amount', 'provider_currency_code', 'classification', 'evidence', 'resolved_by_user_id', 'resolved_at']);
        });

        Schema::table('reconciliation_runs', function (Blueprint $table): void {
            $table->dropForeign(['product_id']);
            $table->dropIndex('reconciliation_product_status_index');
            $table->dropColumn(['product_id', 'items_checked', 'items_matched', 'items_mismatched']);
        });
    }
};
