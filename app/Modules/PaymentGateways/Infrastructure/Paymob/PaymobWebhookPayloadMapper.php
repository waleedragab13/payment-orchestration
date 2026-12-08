<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Contracts\WebhookPayloadMapperInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\VerifiedPaymentWebhookData;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PaymobWebhookPayloadMapper implements WebhookPayloadMapperInterface
{
    /** @param array<string, mixed> $payload */
    public function map(array $payload, GatewayAccountContext $account): VerifiedPaymentWebhookData
    {
        $obj = is_array($payload['obj'] ?? null) ? $payload['obj'] : [];
        $order = is_array($obj['order'] ?? null) ? $obj['order'] : [];
        $claims = is_array($obj['payment_key_claims'] ?? null) ? $obj['payment_key_claims'] : [];
        $currency = strtoupper((string) ($obj['currency'] ?? ''));
        $minorUnits = (int) DB::table('currencies')->where('code', $currency)->value('minor_units');
        $amount = $obj['amount_cents'] ?? null;
        if ($currency === '' || (! is_int($amount) && ! (is_string($amount) && ctype_digit($amount)))) {
            throw new RuntimeException('Paymob callback evidence is incomplete.');
        }

        $actual = $minorUnits > 0 ? bcdiv((string) $amount, '1'.str_repeat('0', $minorUnits), $minorUnits) : (string) $amount;
        $money = new Money($actual, $currency, $minorUnits);
        $success = filter_var($obj['success'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pending = filter_var($obj['pending'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $status = $pending ? 'pending' : ($success ? 'succeeded' : 'failed');

        return new VerifiedPaymentWebhookData(
            status: $status,
            transactionId: isset($obj['id']) ? (string) $obj['id'] : '',
            providerOrderId: isset($order['id']) ? (string) $order['id'] : null,
            providerIntentionId: isset($claims['next_payment_intention']) ? (string) $claims['next_payment_intention'] : null,
            attemptPublicId: isset($order['merchant_order_id']) ? (string) $order['merchant_order_id'] : null,
            amountMinor: $money->toMinorUnitsString(),
            currency: $currency,
            merchantAccountId: (int) ($obj['integration_id'] ?? 0),
            occurredAt: isset($obj['created_at']) ? (string) $obj['created_at'] : null,
            failureMessage: (string) data_get($obj, 'data.message', 'Provider declined the payment'),
            source: 'paymob.webhook',
            safeEvidence: [
                'provider_event_id' => $obj['id'] ?? null,
                'integration_id' => $obj['integration_id'] ?? null,
                'success' => $success,
                'pending' => $pending,
            ],
        );
    }
}
