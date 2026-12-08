<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Domain\Events\PaymentIntentStatusChanged;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentStatusHistoryRecord;
use Illuminate\Support\Facades\DB;

final class RecordPaymentStatusTransition
{
    public function __construct(private readonly PaymentIntentRepository $intents, private readonly OutboxWriter $outbox) {}

    public function execute(int $productId, string $publicId, PaymentIntentStatus $target, string $source, bool $trustedProviderEvidence, ?string $providerEventId = null, ?string $correlationId = null): PaymentIntentRecord
    {
        return DB::transaction(function () use ($productId, $publicId, $target, $source, $trustedProviderEvidence, $providerEventId, $correlationId) {
            $record = $this->intents->findByPublicId($productId, $publicId, true);
            abort_unless($record, 404);
            $domain = new PaymentIntent(
                publicId: $record->public_id, productId: $record->product_id, sourceSubdomain: $record->source_subdomain,
                externalReference: $record->external_reference, money: $record->money(),
                description: $record->description ?? '', metadata: $record->metadata ?? [], expiresAt: $record->expires_at?->toDateTimeImmutable(),
                status: PaymentIntentStatus::from($record->status),
            );
            $from = $domain->status()->value;
            $domain->transitionTo($target, $trustedProviderEvidence);
            $record->forceFill(['status' => $target->value, 'succeeded_at' => $target === PaymentIntentStatus::Succeeded ? now() : $record->succeeded_at, 'failed_at' => $target === PaymentIntentStatus::Failed ? now() : $record->failed_at])->save();
            PaymentStatusHistoryRecord::query()->create([
                'product_id' => $productId, 'payment_intent_id' => $record->getKey(), 'from_status' => $from,
                'to_status' => $target->value, 'source' => $source, 'correlation_id' => $correlationId,
                'provider_event_id' => $providerEventId, 'metadata' => [], 'created_at' => now(),
            ]);
            $event = new PaymentIntentStatusChanged($record->public_id, $from, $target->value);
            $this->outbox->record($productId, 'payment-intent:'.$record->public_id.':status:'.str_replace('.', '_', $target->value).':'.($providerEventId ?: $record->updated_at?->timestamp), (string) $record->public_id, $event->type(), $event->payload());

            return $record->load('attempts', 'statusHistory');
        }, 3);
    }
}
