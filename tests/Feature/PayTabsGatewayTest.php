<?php

namespace Tests\Feature;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutRequest;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Infrastructure\Exceptions\GatewayTimeoutException;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsAmountConverter;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsGatewayAdapter;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsHttpClient;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsRequestMapper;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsResponseMapper;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsStatusInquiryService;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookVerifier;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class PayTabsGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_hosted_checkout_serializes_major_units_and_uses_regional_endpoint(): void
    {
        Http::fake(['https://secure-egypt.paytabs.com/payment/request' => Http::response([
            'tran_ref' => 'TST123',
            'cart_id' => 'engaz_01JTESTATTEMPT',
            'profile_id' => 123456,
            'redirect_url' => 'https://secure-egypt.paytabs.com/payment/page/test',
        ], 200)]);

        $response = (new PayTabsGatewayAdapter(
            new PayTabsHttpClient,
            new PayTabsRequestMapper(new PayTabsAmountConverter),
            new PayTabsResponseMapper,
        ))->createHostedCheckout($this->account(), new HostedCheckoutRequest(
            attemptPublicId: '01JTESTATTEMPT',
            description: 'CRM order',
            money: new Money('2500.00', 'EGP', 2),
            paymentMethod: 'card',
            billingData: $this->billingData(),
            notificationUrl: 'https://example.test/api/v1/webhooks/paytabs',
            redirectionUrl: 'https://example.test/payments/return/paytabs',
        ));

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://secure-egypt.paytabs.com/payment/request'
                && $request->hasHeader('authorization', 'server-key')
                && $request['profile_id'] === 123456
                && $request['cart_amount'] === '2500.00'
                && $request['cart_currency'] === 'EGP'
                && $request['cart_id'] === 'engaz_01JTESTATTEMPT'
                && $request['payment_methods'] === ['creditcard'];
        });
        $this->assertSame('TST123', $response->providerIntentionId);
        $this->assertSame('https://secure-egypt.paytabs.com/payment/page/test', $response->checkoutUrl);
    }

    public function test_provider_timeout_is_ambiguous(): void
    {
        Http::fake(['https://secure-egypt.paytabs.com/payment/request' => Http::response([], 500)]);

        $this->expectException(GatewayTimeoutException::class);
        (new PayTabsGatewayAdapter(
            new PayTabsHttpClient,
            new PayTabsRequestMapper(new PayTabsAmountConverter),
            new PayTabsResponseMapper,
        ))->createHostedCheckout($this->account(), new HostedCheckoutRequest(
            '01JTESTATTEMPT', 'CRM order', new Money('1.00', 'EGP', 2), 'card', $this->billingData(), null, null,
        ));
    }

    public function test_callback_and_return_signatures_use_different_documented_canonicalization(): void
    {
        $verifier = new PayTabsWebhookVerifier;
        $raw = '{"tran_ref":"TST123","cart_id":"engaz_01JTESTATTEMPT"}';
        $this->assertTrue($verifier->verify([], hash_hmac('sha256', $raw, 'server-key'), $this->account(), $raw));
        $this->assertFalse($verifier->verify([], str_repeat('0', 64), $this->account(), $raw));

        $return = ['cartId' => 'engaz_01JTESTATTEMPT', 'respCode' => 'G00000', 'respMessage' => 'Authorised', 'respStatus' => 'A', 'tranRef' => 'TST123'];
        ksort($return);
        $return['signature'] = hash_hmac('sha256', http_build_query($return), 'server-key');
        $this->assertTrue($verifier->verifyReturn($return, $this->account()));
    }

    public function test_query_maps_authoritative_status_and_exact_minor_units(): void
    {
        DB::table('currencies')->updateOrInsert(['code' => 'EGP'], ['name' => 'Egyptian Pound', 'minor_units' => 2, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]);
        Http::fake(['https://secure-egypt.paytabs.com/payment/query' => Http::response([
            'tran_ref' => 'TST123', 'cart_id' => 'engaz_01JTESTATTEMPT', 'profile_id' => 123456, 'cart_currency' => 'EGP', 'cart_amount' => '2500.00',
            'payment_result' => ['response_status' => 'A', 'response_code' => 'G00000', 'response_message' => 'Authorised'],
        ])]);

        $result = (new PayTabsStatusInquiryService(new PayTabsHttpClient, new PayTabsAmountConverter))->inquire($this->account(), new ProviderStatusInquiryRequest(transactionId: 'TST123'));

        $this->assertSame('succeeded', $result->status);
        $this->assertTrue($result->authoritative);
        $this->assertSame('250000', $result->amountMinor);
        $this->assertSame('EGP', $result->currency);
    }

    private function account(): GatewayAccountContext
    {
        return new GatewayAccountContext(1, 1, 'paytabs', 'sandbox', ['server_key' => 'server-key'], [
            'profile_id' => 123456,
            'region' => 'EGY',
            'payment_methods' => ['card'],
        ]);
    }

    /** @return array<string, string> */
    private function billingData(): array
    {
        return ['first_name' => 'Test', 'last_name' => 'Customer', 'email' => 'test@example.com', 'phone_number' => '+201000000000', 'apartment' => '1', 'street' => 'Test street', 'building' => '1', 'city' => 'Cairo', 'country' => 'EG', 'floor' => '1', 'state' => 'Cairo'];
    }
}
