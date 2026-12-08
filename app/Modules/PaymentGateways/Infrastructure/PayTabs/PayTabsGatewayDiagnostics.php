<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Contracts\GatewayDiagnosticsInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayDiagnosticResult;

final class PayTabsGatewayDiagnostics implements GatewayDiagnosticsInterface
{
    public function diagnose(GatewayAccountContext $account): GatewayDiagnosticResult
    {
        $serverKey = $account->credentials['server_key'] ?? null;
        $profileId = $account->configuration['profile_id'] ?? null;
        $region = strtoupper((string) ($account->configuration['region'] ?? ''));
        $endpoint = (string) ($account->configuration['api_base_url'] ?? config('paytabs.regions.'.$region, ''));
        $profileValid = is_int($profileId) || (is_string($profileId) && ctype_digit($profileId));
        $regionValid = array_key_exists($region, config('paytabs.regions', []));
        $endpointValid = filter_var($endpoint, FILTER_VALIDATE_URL) !== false && parse_url($endpoint, PHP_URL_SCHEME) === 'https';
        $paymentMethods = $account->configuration['payment_methods'] ?? null;

        $checks = [
            ['key' => 'credential.server_key', 'status' => is_string($serverKey) && $serverKey !== '' ? 'passed' : 'failed', 'message' => is_string($serverKey) && $serverKey !== '' ? 'Server key is configured.' : 'Server key is missing.'],
            ['key' => 'configuration.profile_id', 'status' => $profileValid ? 'passed' : 'failed', 'message' => $profileValid ? 'Profile ID is configured.' : 'Profile ID is missing or invalid.'],
            ['key' => 'configuration.region', 'status' => $regionValid ? 'passed' : 'failed', 'message' => $regionValid ? 'PayTabs region is supported.' : 'PayTabs region is not supported.'],
            ['key' => 'configuration.endpoint', 'status' => $endpointValid ? 'passed' : 'failed', 'message' => $endpointValid ? 'PayTabs HTTPS endpoint is configured.' : 'PayTabs endpoint must use HTTPS.'],
            ['key' => 'configuration.payment_methods', 'status' => is_array($paymentMethods) && $paymentMethods !== [] ? 'passed' : 'failed', 'message' => is_array($paymentMethods) && $paymentMethods !== [] ? 'Payment methods are configured.' : 'At least one payment method is required.'],
            ['key' => 'provider.credential_validation', 'status' => 'unsupported', 'message' => 'PayTabs does not expose a safe no-charge credential validation endpoint in this adapter.'],
        ];
        $failed = count(array_filter($checks, static fn (array $check): bool => $check['status'] === 'failed')) > 0;

        return new GatewayDiagnosticResult(
            status: $failed ? 'failed' : 'partial',
            summary: $failed ? 'PayTabs account configuration needs attention.' : 'Local PayTabs checks passed; provider credential validation is unsupported.',
            checks: $checks,
        );
    }
}
