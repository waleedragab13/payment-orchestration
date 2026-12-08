<?php

namespace Tests\Feature;

use App\Modules\Notifications\Infrastructure\Services\SafeWebhookUrlValidator;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobStatusInquiryService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

final class Sprint06ReliabilityTest extends TestCase
{
    public function test_paymob_inquiry_uses_bearer_auth_and_maps_authoritative_evidence(): void
    {
        Http::fake(['https://accept.paymob.com/api/acceptance/transactions/123' => Http::response([
            'id' => 123, 'success' => true, 'pending' => false, 'amount_cents' => 250000, 'currency' => 'EGP', 'integration_id' => 123,
        ])]);

        $result = (new PaymobStatusInquiryService)->inquire($this->account(), new ProviderStatusInquiryRequest(transactionId: '123'));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://accept.paymob.com/api/acceptance/transactions/123' && $request->hasHeader('Authorization', 'Bearer auth-token'));
        $this->assertSame('succeeded', $result->status);
        $this->assertTrue($result->authoritative);
        $this->assertSame('250000', $result->amountMinor);
    }

    public function test_webhook_destination_policy_rejects_insecure_and_private_urls(): void
    {
        $validator = new SafeWebhookUrlValidator;

        $this->expectException(InvalidArgumentException::class);
        $validator->validate('http://localhost/callback');
    }

    private function account(): GatewayAccountContext
    {
        return new GatewayAccountContext(1, 1, 'paymob', 'sandbox', ['auth_token' => 'auth-token'], ['regional_base_url' => 'https://accept.paymob.com']);
    }
}
