<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\PaymentGateways\Domain\Contracts\WebhookVerificationInterface;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;

final class PaymobWebhookVerifier implements WebhookVerificationInterface
{
    /** @param array<string, mixed> $payload */
    public function verify(array $payload, string $providedSignature, GatewayAccountContext $account, ?string $rawPayload = null): bool
    {
        $obj = $payload['obj'] ?? null;

        if (! is_array($obj) || $providedSignature === '') {
            return false;
        }

        $order = is_array($obj['order'] ?? null) ? $obj['order'] : [];
        $source = is_array($obj['source_data'] ?? null) ? $obj['source_data'] : [];
        $values = [
            $obj['amount_cents'] ?? '',
            $obj['created_at'] ?? '',
            $obj['currency'] ?? '',
            $obj['error_occured'] ?? '',
            $obj['has_parent_transaction'] ?? '',
            $obj['id'] ?? '',
            $obj['integration_id'] ?? '',
            $obj['is_3d_secure'] ?? '',
            $obj['is_auth'] ?? '',
            $obj['is_capture'] ?? '',
            $obj['is_refunded'] ?? '',
            $obj['is_standalone_payment'] ?? '',
            $obj['is_voided'] ?? '',
            $order['id'] ?? '',
            $obj['owner'] ?? '',
            $obj['pending'] ?? '',
            $source['pan'] ?? '',
            $source['sub_type'] ?? '',
            $source['type'] ?? '',
            $obj['success'] ?? '',
        ];
        $canonical = implode('', array_map(static fn ($value): string => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value, $values));
        foreach ($account->credentialCandidates('hmac_secret') as $secret) {
            $expected = hash_hmac('sha512', $canonical, $secret);
            if (hash_equals(strtolower($expected), strtolower($providedSignature))) {
                return true;
            }
        }

        return false;
    }
}
