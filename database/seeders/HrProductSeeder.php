<?php

namespace Database\Seeders;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HrProductSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            DB::table('currencies')->insertOrIgnore([
                'code' => 'EGP',
                'name' => 'Egyptian Pound',
                'symbol' => 'E£',
                'minor_units' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $product = Product::query()->firstOrCreate(
                ['code' => 'hr'],
                [
                    'public_id' => (string) Str::ulid(),
                    'name' => 'HR',
                    'description' => 'Engaz HR product integration.',
                    'status' => 'active',
                    'allowed_callback_urls' => [],
                    'metadata' => ['integration' => 'hr', 'mode' => 'test-ready'],
                ],
            );

            DB::table('product_currencies')->insertOrIgnore([
                'product_id' => $product->getKey(),
                'currency_code' => 'EGP',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);
    }
}
