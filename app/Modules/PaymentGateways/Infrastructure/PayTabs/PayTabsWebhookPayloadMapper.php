<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Contracts\WebhookPayloadMapperInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\VerifiedPaymentWebhookData;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayException;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

final class PayTabsWebhookPayloadMapper implements WebhookPayloadMapperInterface
{
    /** @param array<string, mixed> $payload */
    public function map(array $payload, GatewayAccountContext $account): VerifiedPaymentWebhookData
    {
        if (isset($payload['amount_minor'], $payload['currency'], $payload['status'])) {
            return new VerifiedPaymentWebhookData(
                status: (string) $payload['status'],
                transactionId: (string) ($payload['transaction_id'] ?? $payload['tran_ref'] ?? ''),
                providerOrderId: isset($payload['provider_order_id']) ? (string) $payload['provider_order_id'] : (isset($payload['cart_id']) ? (string) $payload['cart_id'] : null),
                providerIntentionId: isset($payload['provider_intention_id']) ? (string) $payload['provider_intention_id'] : null,
                attemptPublicId: isset($payload['attempt_public_id']) ? (string) $payload['attempt_public_id'] : $this->attemptPublicId((string) ($payload['cart_id'] ?? '')),
                amountMinor: (string) $payload['amount_minor'],
                currency: strtoupper((string) $payload['currency']),
                merchantAccountId: (int) ($payload['profile_id'] ?? $account->configuration['profile_id'] ?? 0),
                occurredAt: isset($payload['occurred_at']) ? (string) $payload['occurred_at'] : null,
                failureMessage: isset($payload['failure_message']) ? (string) $payload['failure_message'] : null,
                source: 'paytabs.webhook',
                safeEvidence: $payload,
            );
        }

        $tranRef = $payload['tran_ref'] ?? null;
        $cartId = $payload['cart_id'] ?? null;
        $currency = strtoupper((string) ($payload['cart_currency'] ?? ''));
        $amount = $payload['cart_amount'] ?? null;
        $profileId = $payload['profile_id'] ?? $payload['profileId'] ?? null;
        $expectedProfileId = $account->configuration['profile_id'] ?? null;

        if (! is_scalar($tranRef) || ! is_scalar($cartId) || $currency === '' || $amount === null || is_float($amount)) {
            throw new GatewayException('PayTabs callback payload is incomplete.');
        }
        if ($expectedProfileId === null || ($profileId !== null && (string) $profileId !== (string) $expectedProfileId)) {
            throw new GatewayException('PayTabs callback merchant profile does not match the selected account.');
        }

        $minorUnitsValue = DB::table('currencies')->where('code', $currency)->value('minor_units');
        $minorUnits = (int) $minorUnitsValue;
        if ($minorUnitsValue === null) {
            throw new GatewayException('PayTabs callback currency is not configured.');
        }
        if (isset($payload['tran_type']) && strtoupper((string) $payload['tran_type']) !== 'SALE') {
            throw new GatewayException('PayTabs callback is not for a sale transaction.');
        }
        $money = new Money((string) $amount, $currency, $minorUnits);
        $result = is_array($payload['payment_result'] ?? null) ? $payload['payment_result'] : [];
        $providerStatus = strtoupper((string) ($result['response_status'] ?? ''));
        $status = match ($providerStatus) {
            'A' => 'succeeded',
            'D', 'C', 'E' => 'failed',
            default => 'pending',
        };

        return new VerifiedPaymentWebhookData(
            status: $status,
            transactionId: (string) $tranRef,
            providerOrderId: (string) $cartId,
            providerIntentionId: (string) $tranRef,
            attemptPublicId: $this->attemptPublicId((string) $cartId),
            amountMinor: $money->toMinorUnitsString(),
            currency: $currency,
            merchantAccountId: (int) $expectedProfileId,
            occurredAt: isset($result['transaction_time']) ? (string) $result['transaction_time'] : null,
            failureMessage: isset($result['response_message']) ? (string) $result['response_message'] : null,
            source: 'paytabs.webhook',
            safeEvidence: [
                'profile_id' => $expectedProfileId,
                'cart_id' => (string) $cartId,
                'tran_ref' => (string) $tranRef,
                'response_status' => $providerStatus,
                'response_code' => $result['response_code'] ?? null,
                'response_message' => $result['response_message'] ?? null,
                'transaction_time' => $result['transaction_time'] ?? null,
            ],
        );
    }

    private function attemptPublicId(string $cartId): ?string
    {
        $prefix = (string) config('paytabs.cart_id_prefix', 'engaz_');

        return str_starts_with($cartId, $prefix) ? substr($cartId, strlen($prefix)) : null;
    }
}
