<?php

namespace App\Modules\Integrations\Presentation\Policies;

use App\Models\User;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;

final class ProductApiClientPolicy
{
    public function viewAny(User $user, Product $product): bool
    {
        return $user->is_active && $user->canAccessProduct($product->getKey());
    }

    public function manage(User $user, Product $product): bool
    {
        return $this->viewAny($user, $product)
            && $user->hasProductPermission($product->getKey(), 'api-clients.create');
    }

    public function view(User $user, ProductApiClient $client): bool
    {
        return $this->viewAny($user, $client->product);
    }
}
