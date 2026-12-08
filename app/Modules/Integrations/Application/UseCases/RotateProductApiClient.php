<?php

namespace App\Modules\Integrations\Application\UseCases;

use App\Modules\Integrations\Application\DTOs\ProductApiClientCredentials;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;

final class RotateProductApiClient
{
    public function execute(ProductApiClient $mapping): ProductApiClientCredentials
    {
        if (! $mapping->isUsable()) {
            throw ValidationException::withMessages(['client' => 'Only an active client can be rotated.']);
        }

        return DB::transaction(function () use ($mapping): ProductApiClientCredentials {
            $oauthClient = Passport::client()->newQuery()->lockForUpdate()->findOrFail($mapping->oauth_client_id);
            $plainSecret = Str::random(64);

            $oauthClient->secret = $plainSecret;
            $oauthClient->revoked = false;
            $oauthClient->save();
            $oauthClient->tokens()->update(['revoked' => true]);
            Once::flush();

            $mapping->forceFill([
                'status' => 'active',
                'revoked_at' => null,
                'disabled_at' => null,
                'last_rotated_at' => now(),
                'credential_version' => $mapping->credential_version + 1,
            ])->save();

            return new ProductApiClientCredentials($mapping->fresh(), $plainSecret);
        });
    }
}
