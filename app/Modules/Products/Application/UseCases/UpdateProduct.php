<?php

namespace App\Modules\Products\Application\UseCases;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;

final class UpdateProduct
{
    public function execute(Product $product, string $name, string $code, ?string $description): Product
    {
        $product->fill(['name' => $name, 'code' => strtolower($code), 'description' => $description])->save();

        return $product->refresh();
    }
}
