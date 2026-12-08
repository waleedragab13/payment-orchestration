<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('currencies')->insertOrIgnore([
            'code' => 'EGP',
            'name' => 'Egyptian Pound',
            'symbol' => 'E£',
            'minor_units' => 2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('product_currencies')->where('currency_code', 'EGP')->delete();
        DB::table('currencies')->where('code', 'EGP')->delete();
    }
};
