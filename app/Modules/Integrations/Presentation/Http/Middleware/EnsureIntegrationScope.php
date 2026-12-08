<?php

namespace App\Modules\Integrations\Presentation\Http\Middleware;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Contracts\ScopeAuthorizable;
use Laravel\Passport\Exceptions\AuthenticationException;
use Laravel\Passport\Exceptions\MissingScopeException;
use Laravel\Passport\Http\Middleware\ValidateToken;
use League\OAuth2\Server\ResourceServer;

final class EnsureIntegrationScope extends ValidateToken
{
    public function __construct(ResourceServer $server)
    {
        parent::__construct($server);
    }

    protected function validate(ScopeAuthorizable $token, string ...$params): void
    {
        if ($token instanceof AccessToken
            && ! empty($token->oauth_user_id)
            && $token->oauth_user_id !== $token->oauth_client_id) {
            throw new AuthenticationException;
        }

        $mapping = request()->attributes->get('integration.client');
        if (! $mapping instanceof ProductApiClient) {
            throw new AuthenticationException;
        }

        foreach ($params as $scope) {
            if (! in_array($scope, $mapping->permittedScopes(), true) || $token->cant($scope)) {
                throw new MissingScopeException($scope);
            }
        }
    }
}
