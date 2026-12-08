<?php

namespace App\Modules\Integrations\Infrastructure\Services;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Illuminate\Contracts\Hashing\Hasher;
use Laravel\Passport\Bridge\ClientRepository as PassportClientRepository;
use Laravel\Passport\ClientRepository;
use League\OAuth2\Server\Entities\ClientEntityInterface;

final class ProductClientRepository extends PassportClientRepository
{
    public function __construct(ClientRepository $clients, Hasher $hasher)
    {
        parent::__construct($clients, $hasher);
    }

    public function getClientEntity(string $clientIdentifier): ?ClientEntityInterface
    {
        if (! $this->isUsable($clientIdentifier)) {
            return null;
        }

        return parent::getClientEntity($clientIdentifier);
    }

    public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool
    {
        return $this->isUsable($clientIdentifier)
            && parent::validateClient($clientIdentifier, $clientSecret, $grantType);
    }

    private function isUsable(string $clientIdentifier): bool
    {
        return ProductApiClient::query()
            ->where('oauth_client_id', $clientIdentifier)
            ->usable()
            ->exists();
    }
}
