<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\PaymentGateways\Domain\Services\CheckoutContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Infrastructure\Exceptions\GatewayException;
use App\Modules\PaymentGateways\Infrastructure\Exceptions\GatewayTimeoutException;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Payments\Application\DTOs\CreateHostedCheckoutData;
use App\Modules\Payments\Application\DTOs\CreateHostedCheckoutResult;
use App\Modules\Payments\Application\Exceptions\CheckoutIdempotencyConflict;
use App\Modules\Payments\Application\Exceptions\CheckoutOutcomeUnknown;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentCheckoutIdempotencyRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;

final class CreateHostedCheckout
{
    public function __construct(
        private readonly GatewayAccountResolver $accounts,
        private readonly GatewayRegistry $gateways,
        private readonly OutboxWriter $outbox,
    ) {}

    public function execute(CreateHostedCheckoutData $data): CreateHostedCheckoutResult
    {
        $intent = PaymentIntentRecord::query()
            ->forProduct($data->productId)
            ->where('public_id', $data->paymentIntentPublicId)
            ->firstOrFail();
        $account = $this->accounts->resolveForProduct($data->productId, $data->gatewayCode, $intent->currency_code, $data->environment);

        [$reservation, $attempt, $intent] = DB::transaction(function () use ($data, $account): array {
            $intent = PaymentIntentRecord::query()
                ->forProduct($data->productId)
                ->where('public_id', $data->paymentIntentPublicId)
                ->lockForUpdate()
                ->firstOrFail();
            $this->assertIntentCanCheckout($intent);

            $reservation = PaymentCheckoutIdempotencyRecord::query()
                ->where('product_id', $data->productId)
                ->where('client_scope', $data->clientScope)
                ->where('key', $data->idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($reservation !== null) {
                if (! hash_equals($reservation->request_hash, $data->requestHash)) {
                    throw new CheckoutIdempotencyConflict('The Idempotency-Key was already used with a different checkout request.');
                }

                if ($reservation->status === 'completed') {
                    return [$reservation, null, $intent];
                }

                if ($reservation->status === 'failed') {
                    throw new CheckoutIdempotencyConflict('The previous checkout request failed; use a new Idempotency-Key after correcting the request.');
                }

                if ($reservation->status === 'unknown' || $reservation->provider_request_started_at !== null) {
                    throw new CheckoutOutcomeUnknown('The previous gateway request has an unknown outcome. Reconcile it before retrying.');
                }

                if ($reservation->locked_until?->isFuture()) {
                    throw new CheckoutIdempotencyConflict('The checkout request is already being processed.');
                }

                $reservation->forceFill([
                    'lock_token' => hash('sha256', (string) Str::uuid()),
                    'locked_until' => now()->addSeconds((int) config('payments.idempotency_lease_seconds', 120)),
                    'last_error' => null,
                ])->save();
            } else {
                if (PaymentAttemptRecord::query()->where('payment_intent_id', $intent->getKey())->whereIn('status', ['initiated', 'pending', 'processing', 'unknown'])->exists()) {
                    throw new CheckoutIdempotencyConflict('This payment intent already has an active checkout attempt. Reuse its Idempotency-Key.');
                }

                $reservation = PaymentCheckoutIdempotencyRecord::query()->create([
                    'product_id' => $data->productId,
                    'payment_intent_id' => $intent->getKey(),
                    'client_scope' => $data->clientScope,
                    'key' => $data->idempotencyKey,
                    'request_hash' => $data->requestHash,
                    'status' => 'processing',
                    'lock_token' => hash('sha256', (string) Str::uuid()),
                    'locked_until' => now()->addSeconds((int) config('payments.idempotency_lease_seconds', 120)),
                ]);
            }

            $attempt = new PaymentAttemptRecord;
            $attempt->fill([
                'public_id' => (string) Str::ulid(),
                'product_id' => $data->productId,
                'payment_intent_id' => $intent->getKey(),
                'payment_gateway_account_id' => $account->id,
                'attempt_number' => ((int) PaymentAttemptRecord::query()->where('payment_intent_id', $intent->getKey())->max('attempt_number')) + 1,
                'amount' => $intent->amount,
                'currency_code' => $intent->currency_code,
                'status' => 'initiated',
                'request_metadata' => ['gateway' => $data->gatewayCode, 'payment_method' => $data->paymentMethod],
                'started_at' => now(),
            ]);
            $attempt->save();
            $reservation->forceFill(['payment_attempt_id' => $attempt->getKey()])->save();

            return [$reservation, $attempt, $intent];
        }, 3);

        if ($reservation->status === 'completed') {
            return new CreateHostedCheckoutResult($this->decryptResponse($reservation), true);
        }

        // Query Builder::whereKey() targets a literal `key` column. This table's
        // primary key is `id`, while `key` stores the idempotency UUID.
        DB::table('payment_checkout_idempotencies')->where('id', $reservation->getKey())->update([
            'provider_request_started_at' => now(),
            'locked_until' => now()->addSeconds((int) config('payments.idempotency_lease_seconds', 120)),
            'updated_at' => now(),
        ]);
        $attempt->forceFill(['provider_request_started_at' => now()])->save();

        $gatewayRequest = new CheckoutContext(
            attemptPublicId: (string) $attempt->public_id,
            description: (string) ($intent->description ?? ''),
            money: $intent->money(),
            paymentMethod: $data->paymentMethod,
            billingData: $data->billingData,
            notificationUrl: $this->registeredRouteUrl($this->gateways->webhookRouteName($data->gatewayCode)),
            redirectionUrl: $data->redirectionUrl ?: $this->registeredRouteUrl($this->gateways->returnRouteName($data->gatewayCode)),
            metadata: $data->metadata,
        );

        try {
            $response = $this->gateways->hostedCheckout($data->gatewayCode)->createCheckout($account, $gatewayRequest);
        } catch (GatewayTimeoutException $exception) {
            $this->markUnknown($reservation, $attempt, $exception->getMessage());
            throw new CheckoutOutcomeUnknown('The gateway request timed out; its outcome is unknown. Reconcile before retrying.', previous: $exception);
        } catch (GatewayException $exception) {
            $this->markFailed($reservation, $attempt, $exception->getMessage());
            throw $exception;
        }

        $result = [
            'payment_intent_id' => $intent->public_id,
            'payment_attempt_id' => $attempt->public_id,
            'gateway' => $data->gatewayCode,
            'status' => 'pending',
            'checkout_url' => $response->checkoutUrl,
            'provider_intention_id' => $response->providerIntentionId,
            'provider_order_id' => $response->providerOrderId,
        ];

        DB::transaction(function () use ($data, $reservation, $attempt, $intent, $response, $result): void {
            $lockedAttempt = PaymentAttemptRecord::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $lockedReservation = PaymentCheckoutIdempotencyRecord::query()->whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();
            $lockedAttempt->forceFill([
                'status' => 'pending',
                'provider_checkout_reference' => $response->providerIntentionId,
                'provider_intention_id' => $response->providerIntentionId,
                'provider_order_id' => $response->providerOrderId,
                'checkout_url_encrypted' => Crypt::encryptString($response->checkoutUrl),
                'response_metadata' => $response->safeMetadata,
            ])->save();
            $lockedReservation->forceFill([
                'status' => 'completed',
                'response_status' => 201,
                'response_encrypted' => Crypt::encryptString(json_encode($result, JSON_THROW_ON_ERROR)),
                'completed_at' => now(),
                'locked_until' => null,
            ])->save();

            $lockedIntent = PaymentIntentRecord::query()->whereKey($intent->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedIntent->status === PaymentIntentStatus::Created->value) {
                $domain = new PaymentIntent(
                    publicId: $lockedIntent->public_id,
                    productId: $lockedIntent->product_id,
                    sourceSubdomain: $lockedIntent->source_subdomain,
                    externalReference: $lockedIntent->external_reference,
                    money: $lockedIntent->money(),
                    description: (string) ($lockedIntent->description ?? ''),
                    metadata: $lockedIntent->metadata ?? [],
                    expiresAt: $lockedIntent->expires_at?->toDateTimeImmutable(),
                    status: PaymentIntentStatus::Created,
                );
                $domain->transitionTo(PaymentIntentStatus::Processing);
                $lockedIntent->forceFill(['status' => 'processing'])->save();
                PaymentStatusHistoryRecord::query()->create([
                    'product_id' => $data->productId,
                    'payment_intent_id' => $lockedIntent->getKey(),
                    'from_status' => 'created',
                    'to_status' => 'processing',
                    'source' => 'gateway.checkout',
                    'correlation_id' => $data->correlationId,
                    'metadata' => ['gateway' => $data->gatewayCode],
                    'created_at' => now(),
                ]);
                $this->outbox->record($data->productId, 'payment-intent:'.$lockedIntent->public_id.':processing', (string) $lockedIntent->public_id, 'payment_intent.processing', ['payment_intent_id' => $lockedIntent->public_id, 'status' => 'processing']);
            }
        }, 3);

        return new CreateHostedCheckoutResult($result);
    }

    private function assertIntentCanCheckout(PaymentIntentRecord $intent): void
    {
        if (! in_array($intent->status, ['created', 'processing'], true)) {
            throw new RuntimeException('A hosted checkout cannot be created for a finalized payment intent.');
        }
    }

    private function registeredRouteUrl(?string $routeName): ?string
    {
        return $routeName !== null && Route::has($routeName) ? route($routeName) : null;
    }

    private function markUnknown(PaymentCheckoutIdempotencyRecord $reservation, PaymentAttemptRecord $attempt, string $error): void
    {
        DB::transaction(function () use ($reservation, $attempt, $error): void {
            PaymentAttemptRecord::query()->whereKey($attempt->getKey())->update(['status' => 'unknown', 'failure_code' => 'gateway_timeout', 'failure_message' => $error, 'updated_at' => now()]);
            PaymentCheckoutIdempotencyRecord::query()->whereKey($reservation->getKey())->update(['status' => 'unknown', 'unknown_at' => now(), 'last_error' => $error, 'locked_until' => null, 'updated_at' => now()]);
        }, 3);
    }

    private function markFailed(PaymentCheckoutIdempotencyRecord $reservation, PaymentAttemptRecord $attempt, string $error): void
    {
        DB::transaction(function () use ($reservation, $attempt, $error): void {
            PaymentAttemptRecord::query()->whereKey($attempt->getKey())->update(['status' => 'failed', 'failure_code' => 'gateway_rejected', 'failure_message' => $error, 'completed_at' => now(), 'updated_at' => now()]);
            PaymentCheckoutIdempotencyRecord::query()->whereKey($reservation->getKey())->update(['status' => 'failed', 'last_error' => $error, 'locked_until' => null, 'updated_at' => now()]);
        }, 3);
    }

    /** @return array<string, mixed> */
    private function decryptResponse(PaymentCheckoutIdempotencyRecord $reservation): array
    {
        if ($reservation->response_encrypted === null) {
            throw new RuntimeException('Completed checkout response is unavailable.');
        }

        return json_decode(Crypt::decryptString($reservation->response_encrypted), true, 512, JSON_THROW_ON_ERROR);
    }
}
