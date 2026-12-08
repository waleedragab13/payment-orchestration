<?php

namespace App\Modules\Integrations\Application\UseCases;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;

final class GetIntegrationContext
{
    /** @return array<string, mixed> */
    public function execute(ProductApiClient $client): array
    {
        $product = $client->product;

        return [
            'product' => [
                'public_id' => $product->public_id,
                'code' => $product->code,
            ],
            'client' => [
                'public_id' => $client->public_id,
            ],
            'scopes' => $client->permittedScopes(),
        ];
    }
}
