<?php

namespace Tests\Feature;

use App\Modules\Integrations\Application\UseCases\CreateProductApiClient;
use App\Modules\Integrations\Application\UseCases\DisableProductApiClient;
use App\Modules\Integrations\Application\UseCases\RevokeProductApiClient;
use App\Modules\Integrations\Application\UseCases\RotateProductApiClient;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use DateInterval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class IntegrationsOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['integrations.oauth_token_rate_limit_per_minute' => 100]);
        Passport::clientCredentialsTokensExpireIn(new DateInterval('PT10M'));
    }

    public function test_client_credentials_token_can_read_its_product_context(): void
    {
        [$mapping, $secret] = $this->client(['integration:context']);
        $token = $this->token($mapping->oauth_client_id, $secret, 'integration:context');

        $this->withToken($token)->getJson('/api/v1/integration/context')
            ->assertOk()
            ->assertJsonPath('data.product.public_id', $mapping->product->public_id)
            ->assertJsonPath('data.product.code', $mapping->product->code)
            ->assertJsonPath('data.client.public_id', $mapping->public_id)
            ->assertJsonPath('data.scopes.0', 'integration:context');
    }

    public function test_invalid_credentials_do_not_issue_a_token(): void
    {
        [$mapping] = $this->client(['integration:context']);

        $this->postJson('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $mapping->oauth_client_id,
            'client_secret' => 'wrong-secret',
            'scope' => 'integration:context',
        ])->assertUnauthorized()->assertJsonPath('error', 'invalid_client');
    }

    public function test_missing_scope_is_denied_even_when_the_client_is_valid(): void
    {
        [$mapping, $secret] = $this->client([]);
        $token = $this->token($mapping->oauth_client_id, $secret);

        $this->withToken($token)->getJson('/api/v1/integration/context')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_revoked_and_disabled_clients_are_denied(): void
    {
        [$revoked, $revokedSecret] = $this->client(['integration:context']);
        $revokedToken = $this->token($revoked->oauth_client_id, $revokedSecret, 'integration:context');
        app(RevokeProductApiClient::class)->execute($revoked);
        $this->withToken($revokedToken)->getJson('/api/v1/integration/context')->assertUnauthorized();

        [$disabled, $disabledSecret] = $this->client(['integration:context']);
        $disabledToken = $this->token($disabled->oauth_client_id, $disabledSecret, 'integration:context');
        app(DisableProductApiClient::class)->execute($disabled);
        $this->withToken($disabledToken)->getJson('/api/v1/integration/context')->assertUnauthorized();
    }

    public function test_disabled_product_is_denied_and_context_cannot_be_overridden(): void
    {
        [$mapping, $secret] = $this->client(['integration:context']);
        $token = $this->token($mapping->oauth_client_id, $secret, 'integration:context');
        $mapping->product->update(['status' => 'suspended']);

        $this->withToken($token)->getJson('/api/v1/integration/context?product_id=999999')
            ->assertUnauthorized();
    }

    public function test_expired_access_token_is_denied(): void
    {
        [$mapping, $secret] = $this->client(['integration:context']);
        Passport::clientCredentialsTokensExpireIn(new DateInterval('PT1S'));
        $token = $this->token($mapping->oauth_client_id, $secret, 'integration:context');
        sleep(2);

        $this->withToken($token)->getJson('/api/v1/integration/context')->assertUnauthorized();
    }

    public function test_rotation_revokes_old_tokens_and_returns_a_new_secret_once(): void
    {
        [$mapping, $secret] = $this->client(['integration:context']);
        $oldToken = $this->token($mapping->oauth_client_id, $secret, 'integration:context');
        $rotated = app(RotateProductApiClient::class)->execute($mapping);

        $this->withToken($oldToken)->getJson('/api/v1/integration/context')->assertUnauthorized();
        $newToken = $this->token($mapping->oauth_client_id, $rotated->plainSecret, 'integration:context');
        $this->withToken($newToken)->getJson('/api/v1/integration/context')->assertOk();
        $this->assertSame(2, $rotated->client->credential_version);
    }

    public function test_rate_limit_is_keyed_by_client(): void
    {
        config(['integrations.rate_limit_per_minute' => 1]);
        [$mapping, $secret] = $this->client(['integration:context']);
        $token = $this->token($mapping->oauth_client_id, $secret, 'integration:context');

        $this->withToken($token)->getJson('/api/v1/integration/context')->assertOk();
        $this->withToken($token)->getJson('/api/v1/integration/context')->assertStatus(429);
    }

    public function test_client_secret_is_not_returned_by_the_mapping_model(): void
    {
        [$mapping] = $this->client(['integration:context']);

        $this->assertArrayNotHasKey('secret', $mapping->toArray());
        $this->assertArrayNotHasKey('oauth_client_id', $mapping->toArray());
        $this->assertFalse(Schema::hasColumn('product_api_clients', 'secret'));
    }

    /** @return array{0: ProductApiClient, 1: string} */
    private function client(array $scopes): array
    {
        $product = Product::query()->create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Product '.Str::random(5),
            'code' => 'product-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);

        $credentials = app(CreateProductApiClient::class)->execute($product, 'Integration test client', $scopes);

        return [$credentials->client->fresh('product'), $credentials->plainSecret];
    }

    private function token(string $clientId, string $secret, ?string $scope = null): string
    {
        return (string) $this->postJson('/oauth/token', array_filter([
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $secret,
            'scope' => $scope,
        ]))->assertOk()->json('access_token');
    }
}
