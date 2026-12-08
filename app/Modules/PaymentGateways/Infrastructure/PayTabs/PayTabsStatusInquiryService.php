<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Contracts\PaymentStatusInquiryInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Domain\Services\ProviderTransactionStatus;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayException;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PayTabsStatusInquiryService implements PaymentStatusInquiryInterface
{
    public function __construct(
        private readonly PayTabsHttpClient $client,
        private readonly PayTabsAmountConverter $amounts,
    ) {}

    public function inquire(GatewayAccountContext $account, ProviderStatusInquiryRequest $request): ProviderTransactionStatus
    {
        $transactionId = $request->transactionId;
        $cartId = $request->merchantOrderId;
        if (($transactionId === null || $transactionId === '') && ($cartId === null || $cartId === '')) {
            throw new InvalidArgumentException('PayTabs inquiry requires a transaction or cart reference.');
        }
        if ($transactionId !== null && $transactionId !== '' && $cartId !== null && $cartId !== '') {
            throw new InvalidArgumentException('PayTabs inquiry accepts only one reference.');
        }

        $profileId = $account->configuration['profile_id'] ?? null;
        if (! is_int($profileId) && ! (is_string($profileId) && ctype_digit($profileId))) {
            throw new GatewayException('PayTabs profile ID is not configured.');
        }

        $response = $this->client->queryPayment($account, array_filter([
            'profile_id' => (int) $profileId,
            'tran_ref' => $transactionId,
            'cart_id' => $cartId,
        ], static fn ($value): bool => $value !== null && $value !== ''));

        if (array_is_list($response)) {
            $response = collect($response)->first(fn ($item): bool => is_array($item) && ($cartId === null || (string) ($item['cart_id'] ?? '') === $cartId)) ?? [];
        }
        if (! is_array($response) || $response === []) {
            throw new GatewayException('PayTabs inquiry returned no transaction evidence.');
        }
        if (isset($response['profile_id']) && (string) $response['profile_id'] !== (string) $profileId) {
            throw new GatewayException('PayTabs inquiry merchant profile does not match the selected account.');
        }
        if ($transactionId !== null && (string) ($response['tran_ref'] ?? '') !== $transactionId) {
            throw new GatewayException('PayTabs inquiry transaction identity does not match.');
        }
        if ($cartId !== null && (string) ($response['cart_id'] ?? '') !== $cartId) {
            throw new GatewayException('PayTabs inquiry cart identity does not match.');
        }

        $currency = strtoupper((string) ($response['cart_currency'] ?? ''));
        $amount = $response['cart_amount'] ?? null;
        $minorUnitsValue = DB::table('currencies')->where('code', $currency)->value('minor_units');
        $minorUnits = (int) $minorUnitsValue;
        if ($minorUnitsValue === null || $currency === '' || $amount === null || is_float($amount)) {
            throw new GatewayException('PayTabs inquiry returned invalid amount evidence.');
        }
        if (isset($response['tran_type']) && strtoupper((string) $response['tran_type']) !== 'SALE') {
            throw new GatewayException('PayTabs inquiry is not for a sale transaction.');
        }
        $money = new Money((string) $amount, $currency, $minorUnits);
        $result = is_array($response['payment_result'] ?? null) ? $response['payment_result'] : [];
        $providerStatus = strtoupper((string) ($result['response_status'] ?? ''));
        $status = match ($providerStatus) {
            'A' => 'succeeded',
            'D', 'C', 'E' => 'failed',
            default => 'pending',
        };

        return new ProviderTransactionStatus(
            status: $status,
            authoritative: true,
            transactionId: isset($response['tran_ref']) ? (string) $response['tran_ref'] : $transactionId,
            orderId: isset($response['cart_id']) ? (string) $response['cart_id'] : $cartId,
            amountMinor: $this->amounts->toMinorUnits($money->amount, $currency, $minorUnits),
            currency: $currency,
            integrationId: (int) $profileId,
            evidence: [
                'provider_status' => $providerStatus,
                'response_code' => $result['response_code'] ?? null,
                'response_message' => $result['response_message'] ?? null,
                'transaction_time' => $result['transaction_time'] ?? null,
                'profile_id' => (int) $profileId,
            ],
        );
    }
}
