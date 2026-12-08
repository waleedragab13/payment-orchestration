<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Contracts\CheckoutGatewayInterface;
use App\Modules\PaymentGateways\Domain\Contracts\GatewayCapabilitiesInterface;
use App\Modules\PaymentGateways\Domain\Contracts\HostedCheckoutGatewayInterface;
use App\Modules\PaymentGateways\Domain\Services\CheckoutContext;
use App\Modules\PaymentGateways\Domain\Services\CheckoutResult;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutRequest;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutResponse;

final class PayTabsGatewayAdapter implements CheckoutGatewayInterface, GatewayCapabilitiesInterface, HostedCheckoutGatewayInterface
{
    public function __construct(
        private readonly PayTabsHttpClient $client,
        private readonly PayTabsRequestMapper $requests,
        private readonly PayTabsResponseMapper $responses,
    ) {}

    public function createHostedCheckout(GatewayAccountContext $account, HostedCheckoutRequest $request): HostedCheckoutResponse
    {
        return $this->responses->map(
            $this->client->requestPayment($account, $this->requests->map($account, $request)),
            $account,
        );
    }

    public function createCheckout(GatewayAccountContext $account, CheckoutContext $context): CheckoutResult
    {
        $result = $this->createHostedCheckout($account, $context);

        return new CheckoutResult($result->providerIntentionId, $result->providerOrderId, $result->checkoutUrl, $result->safeMetadata);
    }

    public function capabilities(): array
    {
        return ['hosted_checkout', 'webhooks', 'status_inquiry'];
    }
}
