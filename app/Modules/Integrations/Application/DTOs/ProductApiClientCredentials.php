<?php

namespace App\Modules\Integrations\Application\DTOs;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;

final readonly class ProductApiClientCredentials
{
    public function __construct(
        public ProductApiClient $client,
        public string $plainSecret,
    ) {}
}
