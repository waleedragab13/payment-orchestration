<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Contracts\GatewayDiagnosticsInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayDiagnosticResult;

final class PaymobGatewayDiagnostics implements GatewayDiagnosticsInterface
{
    public function diagnose(GatewayAccountContext $account): GatewayDiagnosticResult
    {
        $checks = [];
        foreach (['auth_token', 'secret_key', 'public_key', 'hmac_secret'] as $key) {
            $configured = is_string($account->credentials[$key] ?? null) && $account->credentials[$key] !== '';
            $checks[] = [
                'key' => 'credential.'.$key,
                'status' => $configured ? 'passed' : 'failed',
                'message' => $configured ? 'Credential is configured.' : 'Credential is missing.',
            ];
        }

        $endpoint = rtrim((string) ($account->configuration['regional_base_url'] ?? ''), '/');
        $host = parse_url($endpoint, PHP_URL_HOST);
        $endpointValid = filter_var($endpoint, FILTER_VALIDATE_URL) !== false
            && parse_url($endpoint, PHP_URL_SCHEME) === 'https'
            && is_string($host)
            && str_ends_with($host, 'paymob.com');
        $checks[] = [
            'key' => 'configuration.endpoint',
            'status' => $endpointValid ? 'passed' : 'failed',
            'message' => $endpointValid ? 'Paymob HTTPS endpoint is valid.' : 'Paymob endpoint must be a trusted HTTPS URL.',
        ];
        $integrationIds = $account->configuration['integration_ids'] ?? null;
        $checks[] = [
            'key' => 'configuration.integration_ids',
            'status' => is_array($integrationIds) && $integrationIds !== [] ? 'passed' : 'failed',
            'message' => is_array($integrationIds) && $integrationIds !== [] ? 'Integration IDs are configured.' : 'At least one integration ID is required.',
        ];
        $checks[] = [
            'key' => 'provider.credential_validation',
            'status' => 'unsupported',
            'message' => 'Paymob does not expose a safe no-charge credential validation endpoint in this adapter.',
        ];

        $failed = count(array_filter($checks, static fn (array $check): bool => $check['status'] === 'failed')) > 0;

        return new GatewayDiagnosticResult(
            status: $failed ? 'failed' : 'partial',
            summary: $failed ? 'Paymob account configuration needs attention.' : 'Local Paymob checks passed; provider credential validation is unsupported.',
            checks: $checks,
        );
    }
}
