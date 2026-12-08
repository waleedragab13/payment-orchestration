<?php

namespace App\Modules\PaymentGateways\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PaymentGateways\Application\UseCases\ProcessVerifiedPaymentWebhook;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookPayloadMapper;
use App\Modules\PaymentGateways\Infrastructure\PayTabs\PayTabsWebhookVerifier;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentWebhookEventRecord;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class PayTabsWebhookController extends Controller
{
    public function __construct(
        private readonly GatewayAccountResolver $accounts,
        private readonly PayTabsWebhookVerifier $verifier,
        private readonly PayTabsWebhookPayloadMapper $mapper,
        private readonly ProcessVerifiedPaymentWebhook $processor,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        try {
            $payload = $request->json()->all();
            if (! is_array($payload) || $payload === []) {
                $payload = $request->all();
            }
        } catch (\Throwable) {
            return $this->error('Invalid webhook payload.', 400, $request);
        }

        $profileId = $payload['profile_id'] ?? $payload['profileId'] ?? null;
        if (! is_int($profileId) && ! (is_string($profileId) && ctype_digit($profileId))) {
            return $this->error('PayTabs merchant profile is missing.', 400, $request);
        }

        $signature = (string) $request->header('Signature', '');
        $matches = collect($this->accounts->activeAccountsForGateway('paytabs'))
            ->filter(fn ($candidate): bool => (string) ($candidate->configuration['profile_id'] ?? '') === (string) $profileId)
            ->filter(fn ($candidate): bool => $this->verifier->verify($payload, $signature, $candidate, $raw))
            ->values();
        if ($matches->count() !== 1) {
            return $this->error('Webhook signature verification failed.', 401, $request);
        }
        $account = $matches->first();

        try {
            $data = $this->mapper->map($payload, $account);
        } catch (\Throwable) {
            return $this->error('Invalid PayTabs webhook evidence.', 422, $request);
        }

        $deduplicationKey = $data->transactionId !== '' ? 'provider:'.$data->transactionId : 'payload:'.hash('sha256', $raw);
        $event = PaymentWebhookEventRecord::query()->firstOrCreate(
            ['payment_gateway_account_id' => $account->id, 'event_deduplication_key' => $deduplicationKey],
            [
                'public_id' => (string) Str::ulid(),
                'provider_event_id' => $data->transactionId !== '' ? $data->transactionId : null,
                'deduplication_source' => $data->transactionId !== '' ? 'provider_event_id' : 'payload_fingerprint',
                'event_type' => 'PAYTABS_CALLBACK',
                'payload_hash' => hash('sha256', $raw),
                'signature_verified' => true,
                'processing_status' => 'verified',
                'payload' => [...$data->safeEvidence, 'status' => $data->status, 'amount_minor' => $data->amountMinor, 'currency' => $data->currency, 'transaction_id' => $data->transactionId, 'provider_intention_id' => $data->providerIntentionId, 'provider_order_id' => $data->providerOrderId, 'attempt_public_id' => $data->attemptPublicId, 'occurred_at' => $data->occurredAt, 'failure_message' => $data->failureMessage],
            ],
        );

        $status = $this->processor->execute($event, $account, $data);

        return response()->json(['success' => true, 'message' => 'Webhook accepted.', 'data' => ['status' => $status], 'errors' => null, 'request_id' => $request->attributes->get('request_id')], 202);
    }

    private function error(string $message, int $status, Request $request): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'data' => null, 'errors' => null, 'request_id' => $request->attributes->get('request_id')], $status);
    }
}
