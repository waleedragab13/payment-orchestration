<?php

namespace App\Modules\PaymentGateways\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PaymentGateways\Application\UseCases\ProcessVerifiedPaymentWebhook;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobWebhookPayloadMapper;
use App\Modules\PaymentGateways\Infrastructure\Paymob\PaymobWebhookVerifier;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentWebhookEventRecord;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class PaymobWebhookController extends Controller
{
    public function __construct(
        private readonly GatewayAccountResolver $accounts,
        private readonly PaymobWebhookVerifier $verifier,
        private readonly ProcessVerifiedPaymentWebhook $processor,
        private readonly PaymobWebhookPayloadMapper $mapper,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $payload = $request->json()->all();
        $obj = is_array($payload['obj'] ?? null) ? $payload['obj'] : [];
        $integrationId = (int) ($obj['integration_id'] ?? 0);
        $signature = (string) ($payload['hmac'] ?? $request->header('X-Paymob-Hmac') ?? $request->query('hmac', ''));

        if ($integrationId < 1 || $obj === []) {
            return $this->error('Invalid webhook payload.', 400, $request);
        }

        $account = collect($this->accounts->activeAccountsForGateway('paymob'))
            ->filter(function (GatewayAccountContext $candidate) use ($integrationId): bool {
                $ids = $candidate->configuration['integration_ids'] ?? [];
                $configured = is_array($ids) ? array_merge(...array_map(static fn ($value): array => is_array($value) ? $value : [$value], $ids)) : [$ids];

                return in_array($integrationId, array_map('intval', $configured), true);
            })
            ->first(fn (GatewayAccountContext $candidate): bool => $this->verifier->verify($payload, $signature, $candidate));

        if (! $account instanceof GatewayAccountContext) {
            return $this->error('Webhook signature verification failed.', 401, $request);
        }

        $transactionId = isset($obj['id']) ? (string) $obj['id'] : null;
        $order = is_array($obj['order'] ?? null) ? $obj['order'] : [];
        $merchantReference = isset($order['merchant_order_id']) ? (string) $order['merchant_order_id'] : null;
        $attempt = PaymentAttemptRecord::query()
            ->where('payment_gateway_account_id', $account->id)
            ->where(function ($query) use ($merchantReference, $obj): void {
                $query->when($merchantReference, fn ($query) => $query->orWhere('public_id', $merchantReference))
                    ->when(isset($obj['payment_key_claims']['next_payment_intention']), fn ($query) => $query->orWhere('provider_intention_id', (string) $obj['payment_key_claims']['next_payment_intention']))
                    ->when(isset($order['id']), fn ($query) => $query->orWhere('provider_order_id', (string) $order['id']));
            })
            ->first();

        $raw = $request->getContent();
        $providerEventId = $transactionId !== null && $transactionId !== '' ? $transactionId : null;
        $deduplicationKey = $providerEventId !== null ? 'provider:'.$providerEventId : 'payload:'.hash('sha256', $raw !== '' ? $raw : json_encode($payload, JSON_THROW_ON_ERROR));
        $event = PaymentWebhookEventRecord::query()->firstOrCreate(
            ['payment_gateway_account_id' => $account->id, 'event_deduplication_key' => $deduplicationKey],
            [
                'public_id' => (string) Str::ulid(),
                'product_id' => $attempt?->product_id,
                'payment_intent_id' => $attempt?->payment_intent_id,
                'provider_event_id' => $providerEventId,
                'deduplication_source' => $providerEventId !== null ? 'provider_event_id' : 'payload_fingerprint',
                'event_type' => (string) ($payload['type'] ?? 'TRANSACTION'),
                'payload_hash' => hash('sha256', $raw !== '' ? $raw : json_encode($payload, JSON_THROW_ON_ERROR)),
                'signature_verified' => true,
                'processing_status' => 'verified',
                'payload' => $payload,
            ],
        );

        try {
            $data = $this->mapper->map($payload, $account);
        } catch (\Throwable) {
            return $this->error('Invalid webhook evidence.', 422, $request);
        }

        $status = $this->processor->execute($event, $account, $data);

        return response()->json([
            'success' => true,
            'message' => 'Webhook accepted.',
            'data' => ['status' => $status],
            'errors' => null,
            'request_id' => $request->attributes->get('request_id'),
        ], 202);
    }

    private function error(string $message, int $status, Request $request): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'data' => null, 'errors' => null, 'request_id' => $request->attributes->get('request_id')], $status);
    }
}
