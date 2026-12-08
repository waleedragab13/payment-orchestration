<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutResponse;
use App\Modules\PaymentGateways\Infrastructure\Paymob\Exceptions\GatewayException;

final class PaymobResponseMapper
{
    /** @param array<string, mixed> $response */
    public function map(array $response, GatewayAccountContext $account): HostedCheckoutResponse
    {
        $intentionId = $response['id'] ?? null;
        $clientSecret = $response['client_secret'] ?? null;
        $orderId = $response['intention_order_id'] ?? null;

        if (! is_scalar($intentionId) || ! is_scalar($clientSecret)) {
            throw new GatewayException('Paymob response did not include a checkout client secret.');
        }

        $checkoutBase = rtrim((string) ($account->configuration['unified_checkout_url'] ?? config('paymob.unified_checkout_url')), '/').'/';
        $publicKey = $account->credentials['public_key'] ?? null;

        if (! is_string($publicKey) || $publicKey === '') {
            throw new GatewayException('Paymob account public key is incomplete.');
        }

        $checkoutUrl = $checkoutBase.'?'.http_build_query([
            'publicKey' => $publicKey,
            'clientSecret' => (string) $clientSecret,
        ], '', '&', PHP_QUERY_RFC3986);

        return new HostedCheckoutResponse(
            providerIntentionId: (string) $intentionId,
            providerOrderId: is_scalar($orderId) ? (string) $orderId : null,
            checkoutUrl: $checkoutUrl,
            safeMetadata: [
                'status' => $response['status'] ?? null,
                'confirmed' => $response['confirmed'] ?? null,
                'payment_methods' => $response['payment_methods'] ?? [],
                'special_reference' => $response['special_reference'] ?? null,
            ],
        );
    }
}
