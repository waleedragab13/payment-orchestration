<?php

namespace App\Modules\Products\Application\Services;

use App\Models\User;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Database\Eloquent\Collection;

final class ProductQueryService
{
    public function forUser(User $user): Collection
    {
        if ($user->hasGlobalProductAccess()) {
            return Product::query()->orderBy('name')->get();
        }

        return $user->products()
            ->wherePivot('status', 'active')
            ->orderBy('products.name')
            ->get();
    }
}
