<?php

namespace App\Modules\Notifications\Infrastructure\Services;

use App\Modules\Notifications\Domain\Contracts\OutboxWriter;
use App\Modules\Notifications\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use Illuminate\Support\Str;

final class EloquentOutboxWriter implements OutboxWriter
{
    public function record(int $productId, string $deduplicationKey, string $aggregateId, string $eventType, array $payload): void
    {
        OutboxMessageRecord::query()->firstOrCreate(
            ['deduplication_key' => $deduplicationKey],
            [
                'event_id' => (string) Str::ulid(),
                'product_id' => $productId,
                'aggregate_type' => 'payment_intent',
                'aggregate_id' => $aggregateId,
                'event_type' => $eventType,
                'payload' => $payload,
                'status' => 'pending',
                'attempt_count' => 0,
                'max_attempts' => 12,
                'available_at' => now(),
            ],
        );
    }
}
