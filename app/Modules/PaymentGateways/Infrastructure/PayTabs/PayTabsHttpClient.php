<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayException;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\Exceptions\GatewayTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

final class PayTabsHttpClient
{
    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function requestPayment(GatewayAccountContext $account, array $payload): array
    {
        return $this->post($account, '/payment/request', $payload);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed>|list<array<string, mixed>> */
    public function queryPayment(GatewayAccountContext $account, array $payload): array
    {
        return $this->post($account, '/payment/query', $payload);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    private function post(GatewayAccountContext $account, string $path, array $payload): array
    {
        $serverKey = $account->credentials['server_key'] ?? null;
        $profileId = $account->configuration['profile_id'] ?? null;
        $baseUrl = rtrim((string) ($account->configuration['api_base_url'] ?? $this->regionUrl($account)), '/');

        if (! is_string($serverKey) || $serverKey === '' || ! is_int($profileId) && ! (is_string($profileId) && ctype_digit($profileId))) {
            throw new GatewayException('PayTabs account credentials are incomplete.');
        }
        if (! $this->isAllowedBaseUrl($baseUrl)) {
            throw new GatewayException('PayTabs account endpoint must use HTTPS.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders(['authorization' => $serverKey])
                ->connectTimeout((int) config('paytabs.connect_timeout_seconds', 5))
                ->timeout((int) config('paytabs.timeout_seconds', 20))
                ->post($baseUrl.$path, $payload);
        } catch (ConnectionException $exception) {
            throw new GatewayTimeoutException('PayTabs request timed out.', previous: $exception);
        }

        if ($response->status() === 408 || $response->status() === 429 || $response->serverError()) {
            throw new GatewayTimeoutException('PayTabs request has an ambiguous outcome.');
        }
        if ($response->failed()) {
            throw new GatewayException('PayTabs rejected the request.');
        }

        $body = $response->json();
        if (! is_array($body)) {
            throw new GatewayException('PayTabs returned an invalid response.');
        }

        return $body;
    }

    private function regionUrl(GatewayAccountContext $account): string
    {
        $region = strtoupper((string) ($account->configuration['region'] ?? config('paytabs.default_region')));
        $url = config("paytabs.regions.{$region}");

        if (! is_string($url) || $url === '') {
            throw new InvalidArgumentException('PayTabs region is not supported.');
        }

        return $url;
    }

    private function isAllowedBaseUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && is_string($host)
            && (in_array(rtrim($url, '/'), config('paytabs.regions', []), true) || str_ends_with($host, '.paytabs.com') || str_ends_with($host, '.paytabs.sa'));
    }
}
