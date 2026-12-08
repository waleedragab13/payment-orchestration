<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Contracts\PaymentStatusInquiryInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\ProviderStatusInquiryRequest;
use App\Modules\PaymentGateways\Domain\Services\ProviderTransactionStatus;
use App\Modules\PaymentGateways\Infrastructure\Paymob\Exceptions\GatewayException;
use App\Modules\PaymentGateways\Infrastructure\Paymob\Exceptions\GatewayTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

final class PaymobStatusInquiryService implements PaymentStatusInquiryInterface
{
    public function inquire(GatewayAccountContext $account, ProviderStatusInquiryRequest $request): ProviderTransactionStatus
    {
        $transactionId = $request->transactionId;
        if ($transactionId === null || $transactionId === '') {
            throw new InvalidArgumentException('Paymob inquiry requires a provider transaction ID.');
        }

        $token = $account->credentials['auth_token'] ?? null;
        $baseUrl = rtrim((string) ($account->configuration['regional_base_url'] ?? config('paymob.regional_base_url')), '/');
        if (! is_string($token) || $token === '' || $baseUrl === '') {
            throw new GatewayException('Paymob status inquiry is not configured for this account.');
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout((int) config('paymob.connect_timeout_seconds', 5))
                ->timeout((int) config('paymob.timeout_seconds', 20))
                ->get($baseUrl.'/api/acceptance/transactions/'.rawurlencode($transactionId));
        } catch (ConnectionException $exception) {
            throw new GatewayTimeoutException('Paymob status inquiry timed out.', previous: $exception);
        }

        if ($response->status() === 408 || $response->status() === 429 || $response->serverError()) {
            throw new GatewayTimeoutException('Paymob status inquiry has an ambiguous outcome.');
        }
        if ($response->failed() || ! is_array($response->json())) {
            throw new GatewayException('Paymob status inquiry failed.');
        }

        $body = $response->json();
        if ((string) ($body['id'] ?? '') !== $transactionId) {
            throw new GatewayException('Paymob returned a transaction identity mismatch.');
        }
        $configured = $account->configuration['integration_ids'] ?? [];
        $configured = is_array($configured) ? array_merge(...array_map(static fn ($value): array => is_array($value) ? $value : [$value], $configured)) : [];
        $integrationId = isset($body['integration_id']) ? (int) $body['integration_id'] : null;
        if ($integrationId === null || ($configured !== [] && ! in_array($integrationId, array_map('intval', $configured), true))) {
            throw new GatewayException('Paymob returned evidence for a different integration.');
        }

        $status = filter_var($body['success'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'succeeded'
            : (filter_var($body['pending'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'pending' : 'failed');
        $amount = isset($body['amount_cents']) && (is_int($body['amount_cents']) || ctype_digit((string) $body['amount_cents'])) ? (string) $body['amount_cents'] : null;

        return new ProviderTransactionStatus(
            status: $status,
            authoritative: true,
            transactionId: $transactionId,
            orderId: isset($body['order']['id']) ? (string) $body['order']['id'] : null,
            amountMinor: $amount,
            currency: isset($body['currency']) ? (string) $body['currency'] : null,
            integrationId: $integrationId,
            evidence: [
                'provider_status' => $status,
                'pending' => (bool) ($body['pending'] ?? false),
                'success' => (bool) ($body['success'] ?? false),
                'updated_at' => $body['updated_at'] ?? null,
            ],
        );
    }
}
