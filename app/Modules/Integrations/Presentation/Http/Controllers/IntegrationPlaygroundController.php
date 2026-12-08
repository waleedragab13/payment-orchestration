<?php

namespace App\Modules\Integrations\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Integrations\Infrastructure\Services\IntegrationPlaygroundHttpClient;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class IntegrationPlaygroundController extends Controller
{
    public function __construct(private readonly IntegrationPlaygroundHttpClient $http) {}

    public function index(Product $product): Response
    {
        $this->authorizePlayground($product);

        return Inertia::render('Admin/Products/IntegrationPlayground', [
            'product' => $product->only(['id', 'name', 'code']),
            'csrfToken' => csrf_token(),
            'baseUrl' => config('integrations.playground.base_url'),
            'clients' => ProductApiClient::query()
                ->where('product_id', $product->getKey())
                ->orderBy('name')
                ->get(['id', 'public_id', 'oauth_client_id', 'name', 'status', 'scopes'])
                ->map(fn (ProductApiClient $client): array => [
                    'id' => $client->getKey(),
                    'public_id' => $client->public_id,
                    'client_id' => $client->oauth_client_id,
                    'name' => $client->name,
                    'status' => $client->status,
                    'scopes' => $client->permittedScopes(),
                ])->values(),
            'currencies' => DB::table('product_currencies')
                ->join('currencies', 'currencies.code', '=', 'product_currencies.currency_code')
                ->where('product_currencies.product_id', $product->getKey())
                ->where('currencies.is_active', true)
                ->orderBy('currencies.code')
                ->get(['currencies.code', 'currencies.name']),
            'gateways' => DB::table('payment_gateways')->where('status', 'active')->orderBy('code')->pluck('code')->values(),
        ]);
    }

    public function token(Product $product, Request $request): JsonResponse
    {
        $this->authorizePlayground($product);
        $data = $request->validate([
            'client_id' => ['required', 'string', 'max:191'],
            'client_secret' => ['required', 'string', 'max:500'],
            'scope' => ['nullable', 'string', 'max:500'],
        ]);
        $this->assertClientBelongsToProduct($product, $data['client_id']);

        try {
            $result = $this->http->token($data['client_id'], $data['client_secret'], (string) ($data['scope'] ?? ''));
        } catch (RuntimeException $exception) {
            return $this->failure($exception->getMessage(), 502);
        }

        $body = $result['body'];
        if ($result['status'] < 400) {
            $body = array_intersect_key($body, array_flip(['access_token', 'token_type', 'expires_in', 'scope']));
        }

        return $this->upstream($result['status'], $body);
    }

    public function createIntent(Product $product, Request $request): JsonResponse
    {
        $this->authorizePlayground($product);
        $data = $request->validate([
            'access_token' => ['required', 'string', 'max:4096'],
            'source_subdomain' => ['required', 'string', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/i'],
            'external_reference' => ['required', 'string', 'max:191'],
            'amount' => ['required', 'string', 'regex:/^-?\d+(?:\.\d{1,4})?$/'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->postApi($request, '/api/v1/payment-intents', $data['access_token'], [
            'source_subdomain' => strtolower($data['source_subdomain']),
            'external_reference' => $data['external_reference'],
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'description' => $data['description'] ?? 'Integration playground test payment',
            'metadata' => ['source' => 'integration_playground'],
        ]);

        return $result;
    }

    public function checkout(Product $product, Request $request): JsonResponse
    {
        $this->authorizePlayground($product);
        $data = $request->validate([
            'access_token' => ['required', 'string', 'max:4096'],
            'payment_intent_id' => ['required', 'string', 'max:191'],
            'gateway' => ['required', 'string', 'max:64'],
            'payment_method' => ['required', 'string', 'max:64'],
            'billing_data' => ['required', 'array'],
            'billing_data.first_name' => ['required', 'string', 'max:100'],
            'billing_data.last_name' => ['required', 'string', 'max:100'],
            'billing_data.email' => ['required', 'email', 'max:191'],
            'billing_data.phone_number' => ['required', 'string', 'max:32'],
            'billing_data.apartment' => ['required', 'string', 'max:100'],
            'billing_data.street' => ['required', 'string', 'max:191'],
            'billing_data.building' => ['required', 'string', 'max:100'],
            'billing_data.city' => ['required', 'string', 'max:100'],
            'billing_data.country' => ['required', 'string', 'max:3'],
            'billing_data.floor' => ['required', 'string', 'max:100'],
            'billing_data.state' => ['required', 'string', 'max:100'],
        ]);

        return $this->postApi($request, '/api/v1/payment-intents/'.rawurlencode($data['payment_intent_id']).'/checkout', $data['access_token'], [
            'gateway' => $data['gateway'],
            'payment_method' => strtolower($data['payment_method']),
            'billing_data' => $data['billing_data'],
        ]);
    }

    public function simulatePayTabsCallback(
        Product $product,
        Request $request,
        GatewayAccountResolver $accounts,
    ): JsonResponse {
        $this->authorizePlayground($product);
        $data = $request->validate([
            'payment_intent_id' => ['required', 'string', 'max:191'],
            'response_status' => ['required', Rule::in(['A', 'D'])],
            'tamper_signature' => ['sometimes', 'boolean'],
        ]);
        $intent = PaymentIntentRecord::query()
            ->forProduct($product->getKey())
            ->where('public_id', $data['payment_intent_id'])
            ->with('attempts')
            ->firstOrFail();
        $attempt = $intent->attempts->sortByDesc('id')->first();
        abort_unless($attempt !== null, 422, 'The payment intent has no checkout attempt.');
        $account = $accounts->resolveAccountForProduct($product->getKey(), (int) $attempt->payment_gateway_account_id);
        abort_unless($account->gatewayCode === 'paytabs', 422, 'The selected payment intent is not a PayTabs checkout.');

        $serverKey = $account->credentials['server_key'] ?? null;
        $profileId = $account->configuration['profile_id'] ?? null;
        abort_unless(is_string($serverKey) && $serverKey !== '' && $profileId !== null, 422, 'The PayTabs account is missing callback credentials.');

        $cartId = (string) config('paytabs.cart_id_prefix', 'engaz_').$attempt->public_id;
        $payload = [
            'tran_ref' => (string) ($attempt->provider_transaction_reference ?: $attempt->provider_intention_id ?: 'test_tran_'.$attempt->public_id),
            'cart_id' => $cartId,
            'cart_currency' => (string) $attempt->currency_code,
            'cart_amount' => (string) $attempt->amount,
            'profile_id' => (int) $profileId,
            'tran_type' => 'sale',
            'payment_result' => [
                'response_status' => $data['response_status'],
                'response_code' => $data['response_status'] === 'A' ? '100' : '_declined',
                'response_message' => $data['response_status'] === 'A' ? 'Test payment approved' : 'Test payment declined',
                'transaction_time' => now()->toIso8601String(),
            ],
        ];
        $raw = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', $raw, $serverKey);
        if ($request->boolean('tamper_signature')) {
            $signature = 'invalid-signature';
        }

        try {
            $result = $this->http->postRaw('/api/v1/webhooks/paytabs', $raw, ['Signature' => $signature]);
        } catch (RuntimeException $exception) {
            return $this->failure($exception->getMessage(), 502);
        }

        return $this->upstream($result['status'], $result['body']);
    }

    private function postApi(Request $request, string $path, string $accessToken, array $payload): JsonResponse
    {
        try {
            $result = $this->http->post($path, $accessToken, $payload, [
                'Idempotency-Key' => (string) Str::uuid(),
                'X-Correlation-Id' => (string) Str::uuid(),
            ]);
        } catch (RuntimeException $exception) {
            return $this->failure($exception->getMessage(), 502);
        }

        return $this->upstream($result['status'], $result['body']);
    }

    private function authorizePlayground(Product $product): void
    {
        abort_unless((bool) config('integrations.playground.enabled'), 404);
        $this->authorize('viewAny', [ProductApiClient::class, $product]);
    }

    private function assertClientBelongsToProduct(Product $product, string $clientId): void
    {
        abort_unless(ProductApiClient::query()->where('product_id', $product->getKey())->where('oauth_client_id', $clientId)->exists(), 404);
    }

    /** @param array<string, mixed> $body */
    private function upstream(int $status, array $body): JsonResponse
    {
        return response()->json(['success' => $status < 400, 'upstream_status' => $status, 'data' => $body], 200);
    }

    private function failure(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'upstream_status' => $status, 'message' => $message, 'data' => null], 200);
    }
}
