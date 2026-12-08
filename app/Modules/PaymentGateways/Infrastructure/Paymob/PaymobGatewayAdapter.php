<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Contracts\CheckoutGatewayInterface;
use App\Modules\PaymentGateways\Domain\Contracts\GatewayCapabilitiesInterface;
use App\Modules\PaymentGateways\Domain\Contracts\HostedCheckoutGatewayInterface;
use App\Modules\PaymentGateways\Domain\Services\CheckoutContext;
use App\Modules\PaymentGateways\Domain\Services\CheckoutResult;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutRequest;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutResponse;
use App\Modules\PaymentGateways\Infrastructure\Paymob\Exceptions\GatewayException;

final class PaymobGatewayAdapter implements CheckoutGatewayInterface, GatewayCapabilitiesInterface, HostedCheckoutGatewayInterface
{
    public function __construct(
        private readonly PaymobHttpClient $client,
        private readonly PaymobAmountConverter $amounts,
        private readonly PaymobResponseMapper $responses,
    ) {}

    public function createHostedCheckout(GatewayAccountContext $account, HostedCheckoutRequest $request): HostedCheckoutResponse
    {
        $configuredMethods = $account->configuration['integration_ids'] ?? [];
        $integrationIds = is_array($configuredMethods) ? ($configuredMethods[$request->paymentMethod] ?? null) : null;
        $integrationIds = is_array($integrationIds) ? $integrationIds : [$integrationIds];
        $integrationIds = array_values(array_filter($integrationIds, static fn ($id): bool => is_int($id) || (is_string($id) && ctype_digit($id))));

        if ($integrationIds === []) {
            throw new GatewayException('The requested Paymob payment method is not configured for this account.');
        }

        $minor = $this->amounts->toProviderNumber($request->money);
        $payload = [
            'amount' => $minor,
            'currency' => $request->money->currency,
            'payment_methods' => array_map('intval', $integrationIds),
            'items' => [[
                'name' => $request->description !== '' ? $request->description : 'Payment intent',
                'amount' => $minor,
                'description' => $request->description !== '' ? $request->description : 'Payment intent',
                'quantity' => 1,
            ]],
            'billing_data' => $request->billingData,
            'special_reference' => $request->attemptPublicId,
            'expiration' => (int) ($account->configuration['expiration_seconds'] ?? config('paymob.expiration_seconds', 3600)),
            'notification_url' => $request->notificationUrl,
            'redirection_url' => $request->redirectionUrl,
        ];
        $payload = array_filter($payload, static fn ($value): bool => $value !== null);

        return $this->responses->map($this->client->createIntention($account, $payload), $account);
    }

    public function createCheckout(GatewayAccountContext $account, CheckoutContext $context): CheckoutResult
    {
        $result = $this->createHostedCheckout($account, $context);

        return new CheckoutResult($result->providerIntentionId, $result->providerOrderId, $result->checkoutUrl, $result->safeMetadata);
    }

    public function capabilities(): array
    {
        return ['hosted_checkout', 'webhooks', 'client_credentials'];
    }
}
