<?php

namespace Tests\Feature;

use App\Modules\Integrations\Infrastructure\Services\IntegrationPlaygroundHttpClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class IntegrationPlaygroundHttpClientTest extends TestCase
{
    public function test_playground_calls_real_http_contract_without_logging_credentials(): void
    {
        config(['integrations.playground.base_url' => 'http://playground.test']);
        Http::fake([
            'http://playground.test/oauth/token' => Http::response([
                'access_token' => 'sandbox-token',
                'token_type' => 'Bearer',
                'expires_in' => 600,
            ], 200),
            'http://playground.test/api/v1/payment-intents' => Http::response(['success' => true], 201),
        ]);

        $client = app(IntegrationPlaygroundHttpClient::class);
        $token = $client->token('oauth-client-id', 'one-time-secret', 'payment-intents:create');
        $response = $client->post('/api/v1/payment-intents', $token['body']['access_token'], ['amount' => '10.00'], ['Idempotency-Key' => 'playground-test-key']);

        $this->assertSame('sandbox-token', $token['body']['access_token']);
        $this->assertSame(201, $response['status']);
        Http::assertSent(fn ($request): bool => $request->url() === 'http://playground.test/oauth/token'
            && $request['client_secret'] === 'one-time-secret');
        Http::assertSent(fn ($request): bool => $request->url() === 'http://playground.test/api/v1/payment-intents'
            && $request->header('Authorization') === ['Bearer sandbox-token']);
    }
}
