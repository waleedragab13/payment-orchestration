<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\PaymentGateways\Domain\Contracts\WebhookVerificationInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;

final class PayTabsWebhookVerifier implements WebhookVerificationInterface
{
    /** @param array<string, mixed> $payload */
    public function verify(array $payload, string $providedSignature, GatewayAccountContext $account, ?string $rawPayload = null): bool
    {
        if ($providedSignature === '' || $rawPayload === null) {
            return false;
        }

        foreach ($account->credentialCandidates('server_key') as $serverKey) {
            if (hash_equals(hash_hmac('sha256', $rawPayload, $serverKey), trim($providedSignature))) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $payload */
    public function verifyReturn(array $payload, GatewayAccountContext $account): bool
    {
        $providedSignature = $payload['signature'] ?? null;
        if (! is_string($providedSignature) || $providedSignature === '') {
            return false;
        }

        unset($payload['signature']);
        $fields = array_filter($payload, static fn ($value): bool => $value !== null && $value !== '');
        ksort($fields);
        $canonical = http_build_query($fields);

        foreach ($account->credentialCandidates('server_key') as $serverKey) {
            if (hash_equals(hash_hmac('sha256', $canonical, $serverKey), $providedSignature)) {
                return true;
            }
        }

        return false;
    }
}
