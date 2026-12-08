<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table): void {
            $table->char('code', 3);
            $table->string('name', 100);
            $table->string('symbol', 16)->nullable();
            $table->unsignedTinyInteger('minor_units');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->primary('code');
            $table->index(['is_active', 'code']);
        });

        DB::statement('ALTER TABLE currencies ADD CONSTRAINT currencies_code_upper_check CHECK (code = upper(code))');
        DB::statement('ALTER TABLE currencies ADD CONSTRAINT currencies_code_length_check CHECK (char_length(code) = 3)');
        DB::statement('ALTER TABLE currencies ADD CONSTRAINT currencies_minor_units_check CHECK (minor_units between 0 and 4)');

        Schema::create('product_currencies', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->char('currency_code', 3);
            $table->timestamps();

            $table->primary(['product_id', 'currency_code']);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_currencies');
        Schema::dropIfExists('currencies');
    }
};
