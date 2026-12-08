<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\HostedCheckoutRequest;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayException;

final class PayTabsRequestMapper
{
    public function __construct(private readonly PayTabsAmountConverter $amounts) {}

    /** @return array<string, mixed> */
    public function map(GatewayAccountContext $account, HostedCheckoutRequest $request): array
    {
        $profileId = $account->configuration['profile_id'] ?? null;
        if (! is_int($profileId) && ! (is_string($profileId) && ctype_digit($profileId))) {
            throw new GatewayException('PayTabs profile ID is not configured.');
        }

        $cartId = $this->cartId($request->attemptPublicId);
        $customer = $this->customerDetails($request->billingData);
        $payload = [
            'profile_id' => (int) $profileId,
            'tran_type' => (string) ($account->configuration['tran_type'] ?? 'sale'),
            'tran_class' => (string) ($account->configuration['tran_class'] ?? 'ecom'),
            'cart_id' => $cartId,
            'cart_description' => $request->description !== '' ? $request->description : 'Payment intent',
            'cart_currency' => $request->money->currency,
            'cart_amount' => $this->amounts->toMajorUnits($request->money),
            'customer_details' => $customer,
            'shipping_details' => $customer,
            'callback' => $this->configuredUrl('paytabs.webhook_url', $request->notificationUrl),
            'return' => $this->configuredUrl('paytabs.redirection_url', $request->redirectionUrl),
        ];

        $paymentMethods = $account->configuration['payment_methods'] ?? [];
        if (is_array($paymentMethods) && $paymentMethods !== []) {
            $paymentMethods = array_values(array_filter($paymentMethods, static fn ($method): bool => is_string($method) && $method !== ''));
            $paymentMethods = array_values(array_unique(array_map(
                fn (string $method): string => $this->providerPaymentMethod($method),
                $paymentMethods,
            )));
            if (! in_array($this->providerPaymentMethod($request->paymentMethod), $paymentMethods, true)) {
                throw new GatewayException('The requested PayTabs payment method is not enabled for this account.');
            }
            $payload['payment_methods'] = $paymentMethods;
        }

        return array_filter($payload, static fn ($value): bool => $value !== null);
    }

    private function providerPaymentMethod(string $paymentMethod): string
    {
        return match (strtolower($paymentMethod)) {
            'card' => 'creditcard',
            default => $paymentMethod,
        };
    }

    private function configuredUrl(string $configKey, ?string $fallback): ?string
    {
        $configured = config($configKey);

        return is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : $fallback;
    }

    public function cartId(string $attemptPublicId): string
    {
        $prefix = (string) config('paytabs.cart_id_prefix', 'engaz_');
        $cartId = $prefix.$attemptPublicId;

        if (strlen($cartId) > (int) config('paytabs.cart_id_max_length', 64)) {
            throw new GatewayException('PayTabs cart ID exceeds the provider limit.');
        }

        return $cartId;
    }

    /** @param array<string, string> $billingData @return array<string, string> */
    private function customerDetails(array $billingData): array
    {
        return [
            'name' => trim(($billingData['first_name'] ?? '').' '.($billingData['last_name'] ?? '')),
            'email' => $billingData['email'] ?? '',
            'phone' => $billingData['phone_number'] ?? '',
            'street1' => $billingData['street'] ?? '',
            'city' => $billingData['city'] ?? '',
            'state' => $billingData['state'] ?? '',
            'country' => strtoupper($billingData['country'] ?? ''),
            'zip' => $billingData['zip'] ?? ($billingData['postal_code'] ?? ''),
        ];
    }
}
