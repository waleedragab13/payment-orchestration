<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Domain\Events\PaymentIntentCancelled;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use Illuminate\Support\Facades\DB;

final class CancelPaymentIntent
{
    public function __construct(
        private readonly PaymentIntentRepository $intents,
        private readonly OutboxWriter $outbox,
    ) {}

    public function execute(int $productId, string $publicId, ?string $correlationId = null): PaymentIntentRecord
    {
        return DB::transaction(function () use ($productId, $publicId, $correlationId) {
            $record = $this->intents->findByPublicId($productId, $publicId, true);
            abort_unless($record, 404);

            $domain = new PaymentIntent(
                publicId: $record->public_id,
                productId: $record->product_id,
                sourceSubdomain: $record->source_subdomain,
                externalReference: $record->external_reference,
                money: $record->money(),
                description: $record->description ?? '',
                metadata: $record->metadata ?? [],
                expiresAt: $record->expires_at?->toDateTimeImmutable(),
                status: PaymentIntentStatus::from($record->status),
            );

            $hasActiveAttempt = $record->attempts()->whereIn('status', ['initiated', 'pending', 'processing', 'unknown'])->exists();
            $from = $domain->status()->value;
            $domain->transitionTo(PaymentIntentStatus::Cancelled, false, $hasActiveAttempt);

            $record->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
            PaymentStatusHistoryRecord::query()->create([
                'product_id' => $productId,
                'payment_intent_id' => $record->getKey(),
                'from_status' => $from,
                'to_status' => 'cancelled',
                'source' => 'api',
                'correlation_id' => $correlationId,
                'metadata' => [],
                'created_at' => now(),
            ]);
            $event = new PaymentIntentCancelled($record->public_id);
            $this->outbox->record($productId, 'payment-intent:'.$record->public_id.':cancelled', (string) $record->public_id, $event->type(), $event->payload());

            return $record->load('attempts', 'statusHistory');
        }, 3);
    }
}
