<?php

namespace Tests\Feature;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutRequest;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobAmountConverter;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobGatewayAdapter;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobHttpClient;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobResponseMapper;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobWebhookVerifier;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class PaymobGatewayTest extends TestCase
{
    public function test_amount_conversion_is_exact_and_checkout_uses_current_intention_api(): void
    {
        Http::fake([
            'https://accept.paymob.com/v1/intention/' => Http::response([
                'id' => 'pi_test_123', 'intention_order_id' => 987, 'client_secret' => 'csk_test_secret', 'status' => 'created',
            ], 201),
        ]);

        $response = (new PaymobGatewayAdapter(new PaymobHttpClient, new PaymobAmountConverter, new PaymobResponseMapper))->createHostedCheckout($this->account(), new HostedCheckoutRequest(
            attemptPublicId: '01JTESTATTEMPT', description: 'CRM order', money: new Money('2500.00', 'EGP', 2), paymentMethod: 'card',
            billingData: $this->billingData(), notificationUrl: 'https://example.test/api/v1/webhooks/paymob', redirectionUrl: 'https://example.test/return',
        ));

        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Token sk_test_secret') && $request['amount'] === 250000 && $request['payment_methods'] === [123] && $request['special_reference'] === '01JTESTATTEMPT');
        $this->assertSame('pi_test_123', $response->providerIntentionId);
        $this->assertStringContainsString('clientSecret=csk_test_secret', $response->checkoutUrl);
    }

    public function test_transaction_hmac_uses_paymob_sha512_field_order(): void
    {
        $payload = ['type' => 'TRANSACTION', 'obj' => [
            'amount_cents' => 100000, 'created_at' => '2024-06-13T11:33:44.592345', 'currency' => 'EGP', 'error_occured' => false,
            'has_parent_transaction' => false, 'id' => 192036465, 'integration_id' => 4097558, 'is_3d_secure' => true,
            'is_auth' => false, 'is_capture' => false, 'is_refunded' => false, 'is_standalone_payment' => true, 'is_voided' => false,
            'order' => ['id' => 217503754], 'owner' => 302852, 'pending' => false,
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'], 'success' => true,
        ]];
        $canonical = '1000002024-06-13T11:33:44.592345EGPfalsefalse1920364654097558truefalsefalsefalsetruefalse217503754302852false2346MasterCardcardtrue';
        $signature = hash_hmac('sha512', $canonical, 'hmac-secret');

        $verifier = new PaymobWebhookVerifier;
        $this->assertTrue($verifier->verify($payload, $signature, $this->account()));
        $this->assertFalse($verifier->verify($payload, str_repeat('0', 128), $this->account()));
    }

    private function account(): GatewayAccountContext
    {
        return new GatewayAccountContext(1, 1, 'paymob', 'sandbox', ['secret_key' => 'sk_test_secret', 'public_key' => 'pk_test_public', 'hmac_secret' => 'hmac-secret'], [
            'regional_base_url' => 'https://accept.paymob.com', 'unified_checkout_url' => 'https://accept.paymob.com/unifiedcheckout/', 'integration_ids' => ['card' => [123], 'wallet' => [456]],
        ]);
    }

    /** @return array<string, string> */
    private function billingData(): array
    {
        return ['first_name' => 'Test', 'last_name' => 'Customer', 'email' => 'test@example.com', 'phone_number' => '+201000000000', 'apartment' => '1', 'street' => 'Test street', 'building' => '1', 'city' => 'Cairo', 'country' => 'EG', 'floor' => '1', 'state' => 'Cairo'];
    }
}
