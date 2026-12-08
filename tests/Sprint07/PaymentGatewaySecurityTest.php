<?php

namespace Tests\Sprint07;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayException;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsResponseMapper;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookVerifier;
use PHPUnit\Framework\TestCase;

final class PaymentGatewaySecurityTest extends TestCase
{
    public function test_paytabs_callback_rejects_a_tampered_raw_body(): void
    {
        $verifier = new PayTabsWebhookVerifier;
        $raw = '{"tran_ref":"TST123","cart_id":"engaz_test"}';
        $signature = hash_hmac('sha256', $raw, 'server-key');

        $this->assertTrue($verifier->verify([], $signature, $this->account(), $raw));
        $this->assertFalse($verifier->verify([], $signature, $this->account(), $raw.' '));
    }

    public function test_paytabs_checkout_response_rejects_wrong_merchant_profile(): void
    {
        $this->expectException(GatewayException::class);
        (new PayTabsResponseMapper)->map([
            'tran_ref' => 'TST123',
            'profile_id' => 999999,
            'redirect_url' => 'https://secure-egypt.paytabs.com/payment/page/test',
        ], $this->account());
    }

    public function test_paytabs_checkout_response_requires_a_valid_redirect_url(): void
    {
        $this->expectException(GatewayException::class);
        (new PayTabsResponseMapper)->map([
            'tran_ref' => 'TST123',
            'profile_id' => 123456,
            'redirect_url' => 'not-a-url',
        ], $this->account());
    }

    private function account(): GatewayAccountContext
    {
        return new GatewayAccountContext(1, 1, 'paytabs', 'sandbox', ['server_key' => 'server-key'], ['profile_id' => 123456]);
    }
}
