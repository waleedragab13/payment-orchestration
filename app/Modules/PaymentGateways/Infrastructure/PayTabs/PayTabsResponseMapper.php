<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutResponse;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayException;

final class PayTabsResponseMapper
{
    /** @param array<string, mixed> $response */
    public function map(array $response, GatewayAccountContext $account): HostedCheckoutResponse
    {
        $tranRef = $response['tran_ref'] ?? null;
        $redirectUrl = $response['redirect_url'] ?? null;
        if (! is_scalar($tranRef) || ! is_string($redirectUrl) || ! filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            throw new GatewayException('PayTabs response did not include a valid hosted checkout URL.');
        }
        if (isset($response['profile_id']) && (string) $response['profile_id'] !== (string) ($account->configuration['profile_id'] ?? '')) {
            throw new GatewayException('PayTabs response merchant profile does not match the selected account.');
        }

        return new HostedCheckoutResponse(
            providerIntentionId: (string) $tranRef,
            providerOrderId: isset($response['cart_id']) && is_scalar($response['cart_id']) ? (string) $response['cart_id'] : null,
            checkoutUrl: $redirectUrl,
            safeMetadata: [
                'profile_id' => $response['profile_id'] ?? null,
                'merchant_id' => $response['merchant_id'] ?? null,
                'trace' => $response['trace'] ?? null,
                'service_id' => $response['serviceId'] ?? null,
            ],
        );
    }
}
