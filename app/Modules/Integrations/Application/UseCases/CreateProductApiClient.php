<?php

namespace App\Modules\Integrations\Application\UseCases;

use App\Modules\Integrations\Application\DTOs\ProductApiClientCredentials;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

final class CreateProductApiClient
{
    public function __construct(private readonly ClientRepository $clients) {}

    public function execute(Product $product, string $name, array $scopes, ?string $expiresAt = null): ProductApiClientCredentials
    {
        $this->assertProductAndScopes($product, $scopes);

        return DB::transaction(function () use ($product, $name, $scopes, $expiresAt): ProductApiClientCredentials {
            $oauthClient = $this->clients->createClientCredentialsGrantClient($name);
            $mapping = ProductApiClient::query()->create([
                'public_id' => (string) Str::ulid(),
                'product_id' => $product->getKey(),
                'oauth_client_id' => (string) $oauthClient->getKey(),
                'name' => $name,
                'scopes' => array_values(array_unique($scopes)),
                'status' => 'active',
                'expires_at' => $expiresAt,
                'metadata' => [],
            ]);

            return new ProductApiClientCredentials($mapping, (string) $oauthClient->plainSecret);
        });
    }

    private function assertProductAndScopes(Product $product, array $scopes): void
    {
        if ($product->status !== 'active' || $product->archived_at !== null) {
            throw ValidationException::withMessages(['product' => 'Only active products may receive API clients.']);
        }

        $invalid = array_values(array_diff($scopes, Passport::scopeIds()));

        if ($invalid !== []) {
            throw ValidationException::withMessages(['scopes' => 'One or more scopes are not supported.']);
        }
    }
}
