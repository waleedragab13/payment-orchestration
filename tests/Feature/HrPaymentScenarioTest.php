<?php

namespace Tests\Feature;

use App\Modules\Integrations\Application\UseCases\CreateProductApiClient;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentGatewayAccountRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Database\Seeders\HrProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class HrPaymentScenarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_can_complete_a_mocked_paytabs_payment_safely(): void
    {
        config(['integrations.oauth_token_rate_limit_per_minute' => 100]);
        app(HrProductSeeder::class)->run();

        $product = Product::query()->where('code', 'hr')->firstOrFail();
        $product->forceFill([
            'allowed_callback_urls' => ['https://hr.example.test/payments/return'],
        ])->save();

        $serverKey = 'hr-test-server-key';
        $profileId = 987654;
        $this->assignPayTabsSandboxAccount($product, $serverKey, $profileId);

        $scopes = [
            'payment-intents:create',
            'payment-intents:read',
            'payment-intents:checkout',
        ];
        $credentials = app(CreateProductApiClient::class)->execute(
            $product,
            'HR automated scenario',
            $scopes,
        );
        $token = (string) $this->postJson('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $credentials->client->oauth_client_id,
            'client_secret' => $credentials->plainSecret,
            'scope' => implode(' ', $scopes),
        ])->assertOk()->json('access_token');

        $intentId = (string) $this->withToken($token)
            ->withHeader('Idempotency-Key', 'hr-test-intent-0001')
            ->postJson('/api/v1/payment-intents', [
                'source_subdomain' => 'company-a',
                'external_reference' => 'HR-TEST-ORDER-0001',
                'amount' => '250.00',
                'currency' => 'EGP',
                'description' => 'HR automated payment scenario',
                'metadata' => ['source' => 'hr', 'mode' => 'automated-test'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'created')
            ->json('data.public_id');

        Http::preventStrayRequests();
        Http::fake([
            'https://secure-egypt.paytabs.com/payment/request' => Http::response([
                'tran_ref' => 'TST-HR-0001',
                'redirect_url' => 'https://secure-egypt.paytabs.com/payment/page/hr-test',
                'profile_id' => $profileId,
            ]),
        ]);

        $checkout = $this->withToken($token)
            ->withHeader('Idempotency-Key', 'hr-test-checkout-0001')
            ->postJson('/api/v1/payment-intents/'.$intentId.'/checkout', [
                'gateway' => 'paytabs',
                'environment' => 'sandbox',
                'payment_method' => 'card',
                'billing_data' => [
                    'first_name' => 'Ahmed',
                    'last_name' => 'Ali',
                    'email' => 'ahmed@example.test',
                    'phone_number' => '+201000000000',
                    'apartment' => 'NA',
                    'street' => 'Test street',
                    'building' => 'NA',
                    'city' => 'Cairo',
                    'country' => 'EGY',
                    'floor' => 'NA',
                    'state' => 'Cairo',
                ],
                'return_url' => 'https://hr.example.test/payments/return',
                'metadata' => ['source' => 'hr'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.gateway', 'paytabs');

        $attemptId = (string) $checkout->json('data.payment_attempt_id');
        $callback = [
            'profile_id' => $profileId,
            'tran_ref' => 'TST-HR-0001',
            'cart_id' => 'engaz_'.$attemptId,
            'cart_amount' => '250.00',
            'cart_currency' => 'EGP',
            'tran_type' => 'SALE',
            'payment_result' => [
                'response_status' => 'A',
                'response_code' => 'G10048',
                'response_message' => 'Authorised',
                'transaction_time' => now()->toISOString(),
            ],
        ];
        $rawCallback = json_encode($callback, JSON_THROW_ON_ERROR);

        $this->postRawPayTabsCallback($rawCallback, 'invalid-signature')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $signature = hash_hmac('sha256', $rawCallback, $serverKey);
        $this->postRawPayTabsCallback($rawCallback, $signature)
            ->assertAccepted()
            ->assertJsonPath('data.status', 'processed');

        $this->postRawPayTabsCallback($rawCallback, $signature)
            ->assertAccepted()
            ->assertJsonPath('data.status', 'duplicate');

        $this->withToken($token)
            ->getJson('/api/v1/payment-intents/'.$intentId)
            ->assertOk()
            ->assertJsonPath('data.status', 'succeeded')
            ->assertJsonPath('data.amount', '250.00')
            ->assertJsonPath('data.currency', 'EGP');

        $this->assertDatabaseHas('payment_transactions', [
            'product_id' => $product->getKey(),
            'provider_transaction_reference' => 'TST-HR-0001',
            'amount' => '250.0000',
            'currency_code' => 'EGP',
        ]);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    private function assignPayTabsSandboxAccount(Product $product, string $serverKey, int $profileId): void
    {
        $gatewayId = DB::table('payment_gateways')->where('code', 'paytabs')->value('id');
        $this->assertNotNull($gatewayId);

        $account = PaymentGatewayAccountRecord::query()->create([
            'public_id' => (string) Str::ulid(),
            'payment_gateway_id' => $gatewayId,
            'display_name' => 'HR PayTabs Test Account',
            'provider_account_identifier' => 'hr-paytabs-test',
            'merchant_reference' => 'hr-paytabs-test',
            'environment' => 'sandbox',
            'region' => 'EGY',
            'status' => 'active',
            'credentials_encrypted' => Crypt::encryptString(json_encode([
                'server_key' => $serverKey,
            ], JSON_THROW_ON_ERROR)),
            'configuration_encrypted' => Crypt::encryptString(json_encode([
                'profile_id' => $profileId,
                'region' => 'EGY',
                'payment_methods' => ['card'],
            ], JSON_THROW_ON_ERROR)),
            'metadata' => ['test_only' => true],
        ]);

        DB::table('gateway_account_currencies')->insert([
            'payment_gateway_account_id' => $account->getKey(),
            'currency_code' => 'EGP',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_payment_gateway_accounts')->insert([
            'product_id' => $product->getKey(),
            'payment_gateway_account_id' => $account->getKey(),
            'routing_priority' => 1,
            'is_default' => true,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function postRawPayTabsCallback(string $body, string $signature)
    {
        return $this->call(
            'POST',
            '/api/v1/webhooks/paytabs',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_SIGNATURE' => $signature,
            ],
            $body,
        );
    }
}
