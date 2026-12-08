<?php

namespace App\Modules\Products\Application\UseCases;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Support\Facades\DB;

final class ArchiveProduct
{
    public function execute(Product $product): Product
    {
        return DB::transaction(function () use ($product): Product {
            $product->forceFill(['status' => 'archived', 'archived_at' => now()])->save();

            return $product->refresh();
        });
    }
}
