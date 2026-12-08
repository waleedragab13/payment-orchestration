<?php

namespace App\Modules\Integrations\Application\UseCases;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Laravel\Passport\Passport;

final class DisableProductApiClient
{
    public function execute(ProductApiClient $mapping): void
    {
        DB::transaction(function () use ($mapping): void {
            Passport::client()->newQuery()->whereKey($mapping->oauth_client_id)->update(['revoked' => true]);
            Passport::token()->newQuery()->where('client_id', $mapping->oauth_client_id)->update(['revoked' => true]);
            $mapping->forceFill(['status' => 'disabled', 'disabled_at' => now()])->save();
            Once::flush();
        });
    }
}
