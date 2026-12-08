<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Infrastructure\Paymob\Exceptions\GatewayException;
use App\Modules\PaymentGateways\Infrastructure\Paymob\Exceptions\GatewayTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class PaymobHttpClient
{
    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function createIntention(GatewayAccountContext $account, array $payload): array
    {
        $secret = $account->credentials['secret_key'] ?? null;
        $baseUrl = rtrim((string) ($account->configuration['regional_base_url'] ?? config('paymob.regional_base_url')), '/');

        if (! is_string($secret) || $secret === '' || $baseUrl === '') {
            throw new GatewayException('Paymob account credentials are incomplete.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders(['Authorization' => 'Token '.$secret])
                ->connectTimeout((int) config('paymob.connect_timeout_seconds', 5))
                ->timeout((int) config('paymob.timeout_seconds', 20))
                ->post($baseUrl.'/v1/intention/', $payload);
        } catch (ConnectionException $exception) {
            throw new GatewayTimeoutException('Paymob intention request timed out.', previous: $exception);
        }

        if ($response->status() === 408 || $response->status() === 429 || $response->serverError()) {
            throw new GatewayTimeoutException('Paymob intention request did not reach a trusted outcome.');
        }

        if ($response->failed()) {
            throw new GatewayException('Paymob rejected the intention request.');
        }

        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new GatewayException('Paymob returned an invalid intention response.');
        }

        return $decoded;
    }
}
