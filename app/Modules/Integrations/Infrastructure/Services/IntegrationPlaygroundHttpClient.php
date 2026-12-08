<?php

namespace App\Modules\Integrations\Infrastructure\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class IntegrationPlaygroundHttpClient
{
    /** @return array{status:int, body:array<string, mixed>} */
    public function token(string $clientId, string $clientSecret, string $scope): array
    {
        try {
            $response = $this->http()
                ->asForm()
                ->post($this->url('/oauth/token'), [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'scope' => $scope,
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The integration playground could not reach the configured application URL.', previous: $exception);
        }

        $body = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($body)
                ? array_intersect_key($body, array_flip(['access_token', 'token_type', 'expires_in', 'scope', 'error', 'error_description']))
                : ['message' => 'The upstream response was not JSON.'],
        ];
    }

    /** @param array<string, mixed> $payload @param array<string, string> $headers */
    public function post(string $path, string $accessToken, array $payload, array $headers = []): array
    {
        try {
            $response = $this->http()
                ->withToken($accessToken)
                ->withHeaders($headers)
                ->post($this->url($path), $payload);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The integration playground could not reach the configured application URL.', previous: $exception);
        }

        return $this->result($response->status(), $response->json());
    }

    /** @param array<string, string> $headers */
    public function postRaw(string $path, string $rawBody, array $headers = []): array
    {
        try {
            $response = $this->http()
                ->withHeaders($headers)
                ->withBody($rawBody, 'application/json')
                ->post($this->url($path));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The integration playground could not reach the configured application URL.', previous: $exception);
        }

        return $this->result($response->status(), $response->json());
    }

    private function http(): PendingRequest
    {
        $baseUrl = (string) config('integrations.playground.base_url');
        $parts = parse_url($baseUrl);
        $scheme = is_array($parts) ? ($parts['scheme'] ?? null) : null;
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host) || isset($parts['user'], $parts['pass'], $parts['query'], $parts['fragment'])) {
            throw new RuntimeException('The integration playground base URL is invalid.');
        }
        if (app()->environment('production') && $scheme !== 'https') {
            throw new RuntimeException('The integration playground requires HTTPS in production.');
        }

        return Http::acceptJson()
            ->connectTimeout((int) config('integrations.playground.connect_timeout_seconds', 3))
            ->timeout((int) config('integrations.playground.timeout_seconds', 10));
    }

    /** @param mixed $body @return array{status:int, body:array<string, mixed>} */
    private function result(int $status, mixed $body): array
    {
        return [
            'status' => $status,
            'body' => is_array($body) ? $this->redact($body) : ['message' => 'The upstream response was not JSON.'],
        ];
    }

    /** @param array<string, mixed> $value @return array<string, mixed> */
    private function redact(array $value): array
    {
        $sensitive = ['authorization', 'client_secret', 'server_key', 'secret_key', 'access_token', 'refresh_token'];
        $result = [];
        foreach ($value as $key => $item) {
            if (in_array(strtolower((string) $key), $sensitive, true)) {
                $result[$key] = '[redacted]';
            } elseif (is_array($item)) {
                $result[$key] = $this->redact($item);
            } else {
                $result[$key] = $item;
            }
        }

        return $result;
    }

    private function url(string $path): string
    {
        return rtrim((string) config('integrations.playground.base_url'), '/').'/'.ltrim($path, '/');
    }
}
