<?php

namespace Tests\Feature;

use App\Modules\Integrations\Application\UseCases\CreateProductApiClient;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PaymentIntentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['integrations.oauth_token_rate_limit_per_minute' => 100]);
    }

    public function test_currency_precision_error_is_returned_as_validation_error(): void
    {
        $token = $this->token(['payment-intents:create']);

        $this->withToken($token)
            ->withHeader('Idempotency-Key', 'precision-validation-key')
            ->postJson('/api/v1/payment-intents', $this->payload('precision-order', '1.001'))
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.amount.0', 'The amount does not fit DECIMAL(19,4) or the currency precision.');
    }

    public function test_repeated_cancellation_is_returned_as_a_conflict(): void
    {
        $token = $this->token(['payment-intents:create', 'payment-intents:cancel']);

        $publicId = $this->withToken($token)
            ->withHeader('Idempotency-Key', 'cancel-create-key')
            ->postJson('/api/v1/payment-intents', $this->payload('cancel-order', '10.00'))
            ->assertCreated()
            ->json('data.public_id');

        $this->withToken($token)
            ->postJson('/api/v1/payment-intents/'.$publicId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->withToken($token)
            ->postJson('/api/v1/payment-intents/'.$publicId.'/cancel')
            ->assertConflict()
            ->assertJsonPath('message', 'Payment intent cannot transition from cancelled to cancelled.');
    }

    /** @param list<string> $scopes */
    private function token(array $scopes): string
    {
        $product = Product::query()->create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Payment API Test',
            'code' => 'payment-api-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);
        DB::table('currencies')->updateOrInsert(
            ['code' => 'EGP'],
            ['name' => 'Egyptian Pound', 'minor_units' => 2, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()],
        );
        DB::table('product_currencies')->insert([
            'product_id' => $product->getKey(),
            'currency_code' => 'EGP',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $credentials = app(CreateProductApiClient::class)->execute($product, 'Payment API test client', $scopes);

        return (string) $this->postJson('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $credentials->client->oauth_client_id,
            'client_secret' => $credentials->plainSecret,
            'scope' => implode(' ', $scopes),
        ])->assertOk()->json('access_token');
    }

    /** @return array<string, mixed> */
    private function payload(string $externalReference, string $amount): array
    {
        return [
            'source_subdomain' => 'company-a',
            'external_reference' => $externalReference,
            'amount' => $amount,
            'currency' => 'EGP',
            'description' => 'API error mapping test',
            'metadata' => ['source' => 'test'],
        ];
    }
}
