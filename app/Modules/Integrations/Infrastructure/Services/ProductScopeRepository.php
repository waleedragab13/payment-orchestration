<?php

namespace App\Modules\Integrations\Infrastructure\Services;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Laravel\Passport\Bridge\ScopeRepository;
use Laravel\Passport\ClientRepository;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;

final class ProductScopeRepository extends ScopeRepository
{
    public function __construct(private readonly ClientRepository $clientRepository)
    {
        parent::__construct($clientRepository);
    }

    public function finalizeScopes(
        array $scopes,
        string $grantType,
        ClientEntityInterface $clientEntity,
        ?string $userIdentifier = null,
        ?string $authCodeId = null,
    ): array {
        $finalized = parent::finalizeScopes($scopes, $grantType, $clientEntity, $userIdentifier, $authCodeId);

        if ($grantType !== 'client_credentials') {
            return $finalized;
        }

        $mapping = ProductApiClient::query()
            ->where('oauth_client_id', $clientEntity->getIdentifier())
            ->usable()
            ->first();

        if ($mapping === null) {
            return [];
        }

        $allowed = $mapping->permittedScopes();

        return array_values(array_filter(
            $finalized,
            fn (ScopeEntityInterface $scope): bool => in_array($scope->getIdentifier(), $allowed, true)
        ));
    }
}
