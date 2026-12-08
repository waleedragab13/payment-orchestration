<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_intents') || Schema::hasColumn('payment_intents', 'source_subdomain')) {
            return;
        }

        if (Schema::hasColumn('payment_intents', 'external_company_subdomain')) {
            Schema::table('payment_intents', function (Blueprint $table): void {
                $table->renameColumn('external_company_subdomain', 'source_subdomain');
            });
        } else {
            Schema::table('payment_intents', function (Blueprint $table): void {
                $table->string('source_subdomain', 63)->nullable()->after('product_id');
            });
        }

        $legacyFallback = Schema::hasColumn('payment_intents', 'external_company_id')
            ? "NULLIF(LOWER(external_company_id), '')"
            : 'NULL';

        DB::statement(sprintf(
            "UPDATE payment_intents SET source_subdomain = LEFT(COALESCE(NULLIF(LOWER(source_subdomain), ''), %s, 'legacy'), 63)",
            $legacyFallback,
        ));
        DB::statement('ALTER TABLE payment_intents MODIFY source_subdomain VARCHAR(63) NOT NULL');

        $hasIndex = collect(Schema::getIndexes('payment_intents'))
            ->contains(fn (array $index): bool => $index['name'] === 'payment_intents_product_subdomain_index');

        if (! $hasIndex) {
            Schema::table('payment_intents', function (Blueprint $table): void {
                $table->index(
                    ['product_id', 'source_subdomain', 'created_at'],
                    'payment_intents_product_subdomain_index',
                );
            });
        }
    }

    public function down(): void
    {
        // Compatibility repair: reversing it could discard the canonical source identity.
    }
};
