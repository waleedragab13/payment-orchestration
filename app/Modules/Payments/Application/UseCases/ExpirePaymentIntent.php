<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Domain\Events\PaymentIntentExpired;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use Illuminate\Support\Facades\DB;

final class ExpirePaymentIntent
{
    public function __construct(private readonly PaymentIntentRepository $intents, private readonly OutboxWriter $outbox) {}

    public function execute(int $productId, string $publicId): ?PaymentIntentRecord
    {
        return DB::transaction(function () use ($productId, $publicId) {
            $record = $this->intents->findByPublicId($productId, $publicId, true);
            if (! $record || ! $record->expires_at?->isPast()) {
                return $record;
            }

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
            $activeAttempt = $record->attempts()->whereIn('status', ['initiated', 'pending', 'processing', 'unknown'])->exists();
            $from = $domain->status()->value;
            $domain->transitionTo(PaymentIntentStatus::Expired, false, $activeAttempt);
            $record->forceFill(['status' => 'expired'])->save();
            PaymentStatusHistoryRecord::query()->create([
                'product_id' => $productId, 'payment_intent_id' => $record->getKey(),
                'from_status' => $from, 'to_status' => 'expired', 'source' => 'expiry', 'metadata' => [], 'created_at' => now(),
            ]);
            $event = new PaymentIntentExpired($record->public_id);
            $this->outbox->record($productId, 'payment-intent:'.$record->public_id.':expired', (string) $record->public_id, $event->type(), $event->payload());

            return $record->load('attempts', 'statusHistory');
        }, 3);
    }
}
