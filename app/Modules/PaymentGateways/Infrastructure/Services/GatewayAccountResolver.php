<?php

namespace App\Modules\PaymentGateways\Infrastructure\Services;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Infrastructure\Exceptions\GatewayException;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentGatewayAccountRecord;
use Illuminate\Support\Facades\Crypt;

final class GatewayAccountResolver
{
    public function resolveForProduct(int $productId, string $gatewayCode, string $currencyCode, ?string $environment = null): GatewayAccountContext
    {
        $environment ??= (string) config('payments.gateway_environment', 'sandbox');
        $account = PaymentGatewayAccountRecord::query()
            ->join('payment_gateways', 'payment_gateways.id', '=', 'payment_gateway_accounts.payment_gateway_id')
            ->join('product_payment_gateway_accounts', 'product_payment_gateway_accounts.payment_gateway_account_id', '=', 'payment_gateway_accounts.id')
            ->join('gateway_account_currencies', 'gateway_account_currencies.payment_gateway_account_id', '=', 'payment_gateway_accounts.id')
            ->where('product_payment_gateway_accounts.product_id', $productId)
            ->where('product_payment_gateway_accounts.status', 'active')
            ->where('payment_gateway_accounts.status', 'active')
            ->where('payment_gateway_accounts.environment', $environment)
            ->where('payment_gateways.status', 'active')
            ->where('payment_gateways.code', $gatewayCode)
            ->where('gateway_account_currencies.currency_code', $currencyCode)
            ->orderByDesc('product_payment_gateway_accounts.is_default')
            ->orderBy('product_payment_gateway_accounts.routing_priority')
            ->orderBy('payment_gateway_accounts.id')
            ->select('payment_gateway_accounts.*')
            ->first();

        if ($account === null) {
            throw new GatewayException('No active gateway account supports this product and currency.');
        }

        return $this->context($account, $productId, $gatewayCode);
    }

    public function resolveAccountForProduct(int $productId, int $accountId): GatewayAccountContext
    {
        $account = PaymentGatewayAccountRecord::query()->with('gateway')
            ->whereKey($accountId)
            ->where('status', 'active')
            ->whereHas('gateway', fn ($query) => $query->where('status', 'active'))
            ->whereHas('gatewayAccountCurrencies')
            ->whereHas('productAssignments', fn ($query) => $query->where('product_id', $productId)->where('status', 'active'))
            ->first();

        if ($account === null) {
            throw new GatewayException('Gateway account is not active for this product.');
        }

        return $this->context($account, $productId, $account->gateway?->code ?? '');
    }

    /** @return list<GatewayAccountContext> */
    public function activeAccountsForGateway(string $gatewayCode): array
    {
        return PaymentGatewayAccountRecord::query()
            ->with('gateway')
            ->where('status', 'active')
            ->whereHas('gateway', fn ($query) => $query->where('code', $gatewayCode)->where('status', 'active'))
            ->get()
            ->map(fn (PaymentGatewayAccountRecord $account): GatewayAccountContext => $this->context($account, null, $gatewayCode))
            ->values()
            ->all();
    }

    private function context(PaymentGatewayAccountRecord $account, ?int $productId, string $gatewayCode): GatewayAccountContext
    {
        $gatewayCode = $account->gateway?->code ?? $gatewayCode;

        return new GatewayAccountContext(
            id: (int) $account->id,
            productId: $productId,
            gatewayCode: $gatewayCode,
            environment: (string) $account->environment,
            credentials: $this->decryptJson($account->credentials_encrypted),
            configuration: $this->decryptJson($account->configuration_encrypted),
            previousCredentials: $account->previous_credentials_expires_at?->isFuture() === true
                ? $this->decryptJson($account->previous_credentials_encrypted)
                : [],
        );
    }

    /** @return array<string, mixed> */
    private function decryptJson(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            throw new GatewayException('Gateway account configuration cannot be decrypted.', previous: $exception);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
