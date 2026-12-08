<?php

namespace App\Modules\Products\Presentation\Policies;

use App\Models\User;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;

final class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Product $product): bool
    {
        return $user->canAccessProduct($product->getKey());
    }

    public function create(User $user): bool
    {
        return $user->hasGlobalSuperAdminRole();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasProductPermission($product->getKey(), 'products.update');
    }

    public function archive(User $user, Product $product): bool
    {
        return $user->hasGlobalSuperAdminRole();
    }
}
