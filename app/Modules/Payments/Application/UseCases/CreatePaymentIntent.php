<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\Payments\Application\DTOs\CreatePaymentIntentData;
use App\Modules\Payments\Application\DTOs\CreatePaymentIntentResult;
use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Events\PaymentIntentCreated;
use App\Modules\Payments\Domain\Exceptions\ExternalReferenceConflict;
use App\Modules\Payments\Domain\Exceptions\IdempotencyHashConflict;
use App\Modules\Payments\Domain\Exceptions\IdempotencyInProgress;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\IdempotencyKeyRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreatePaymentIntent
{
    public function __construct(
        private readonly PaymentIntentRepository $intents,
        private readonly OutboxWriter $outbox,
    ) {}

    public function execute(CreatePaymentIntentData $data): CreatePaymentIntentResult
    {
        return DB::transaction(function () use ($data): CreatePaymentIntentResult {
            $product = Product::query()->active()->findOrFail($data->productId);

            $inserted = IdempotencyKeyRecord::query()->insertOrIgnore([
                'product_id' => $data->productId,
                'client_scope' => $data->clientScope,
                'key' => $data->idempotencyKey,
                'request_hash' => $data->requestHash,
                'status' => 'processing',
                'lock_token' => (string) Str::ulid(),
                'locked_at' => now(),
                'locked_until' => now()->addSeconds((int) config('payments.idempotency_lease_seconds')),
                'attempt_count' => 1,
                'last_attempt_at' => now(),
                'expires_at' => now()->addMinutes((int) config('payments.idempotency_ttl_minutes')),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $reservation = IdempotencyKeyRecord::query()
                ->where('product_id', $data->productId)
                ->where('client_scope', $data->clientScope)
                ->where('key', $data->idempotencyKey)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reservation->request_hash !== $data->requestHash) {
                throw new IdempotencyHashConflict;
            }

            if ($reservation->status === 'completed' && $reservation->payment_intent_id) {
                $existing = PaymentIntentRecord::query()->find($reservation->payment_intent_id);

                if ($existing) {
                    return new CreatePaymentIntentResult($existing, true);
                }
            }

            if ($inserted === 0 && $reservation->status === 'processing' && $reservation->locked_until?->isFuture()) {
                throw new IdempotencyInProgress;
            }

            if ($inserted === 0) {
                $reservation->forceFill([
                    'status' => 'processing',
                    'lock_token' => (string) Str::ulid(),
                    'locked_at' => now(),
                    'locked_until' => now()->addSeconds((int) config('payments.idempotency_lease_seconds')),
                    'attempt_count' => ((int) $reservation->attempt_count) + 1,
                    'last_attempt_at' => now(),
                    'last_error' => null,
                    'failed_at' => null,
                    'updated_at' => now(),
                ])->save();
            }

            $currency = DB::table('product_currencies')
                ->join('currencies', 'currencies.code', '=', 'product_currencies.currency_code')
                ->where('product_currencies.product_id', $product->getKey())
                ->where('product_currencies.currency_code', $data->currencyCode)
                ->where('currencies.is_active', true)
                ->first(['currencies.minor_units']);

            abort_unless($currency, 422, 'The currency is not enabled for this product.');

            $money = new Money($data->amount, $data->currencyCode, (int) $currency->minor_units);
            abort_unless($money->isPositive(), 422, 'The payment amount must be greater than zero.');

            $existingExternalReference = PaymentIntentRecord::query()
                ->where('product_id', $data->productId)
                ->where('external_reference', $data->externalReference)
                ->lockForUpdate()
                ->first();
            if ($existingExternalReference) {
                throw new ExternalReferenceConflict;
            }

            $intent = new PaymentIntent(
                publicId: (string) Str::ulid(),
                productId: $data->productId,
                sourceSubdomain: $data->sourceSubdomain,
                externalReference: $data->externalReference,
                money: $money,
                description: $data->description ?? '',
                metadata: $data->metadata,
                expiresAt: now()->addMinutes((int) config('payments.intent_ttl_minutes'))->toDateTimeImmutable(),
            );

            $record = $this->intents->create([
                'public_id' => $intent->publicId,
                'product_id' => $intent->productId,
                'source_subdomain' => $intent->sourceSubdomain,
                'external_reference' => $intent->externalReference,
                'amount' => $intent->money->amount,
                'currency_code' => $intent->money->currency,
                'status' => $intent->status()->value,
                'description' => $intent->description ?: null,
                'metadata' => $intent->metadata,
                'expires_at' => $intent->expiresAt,
            ]);

            PaymentStatusHistoryRecord::query()->create([
                'product_id' => $data->productId,
                'payment_intent_id' => $record->getKey(),
                'from_status' => null,
                'to_status' => 'created',
                'source' => 'api',
                'correlation_id' => $data->correlationId,
                'metadata' => [],
                'created_at' => now(),
            ]);

            $event = new PaymentIntentCreated(
                paymentIntentId: $record->public_id,
                externalReference: $record->external_reference,
                amount: $record->money()->amount,
                currency: $record->currency_code,
            );
            $this->outbox->record($data->productId, 'payment-intent:'.$record->public_id.':created', (string) $record->public_id, $event->type(), $event->payload());

            $reservation->forceFill([
                'status' => 'completed',
                'payment_intent_id' => $record->getKey(),
                'response_status' => 201,
                'response_body' => ['success' => true, 'data' => $record->toPublicArray()],
                'locked_until' => null,
                'completed_at' => now(),
                'updated_at' => now(),
            ])->save();

            return new CreatePaymentIntentResult($record, false);
        }, 3);
    }
}
