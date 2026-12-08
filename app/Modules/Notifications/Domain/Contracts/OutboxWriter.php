<?php

namespace App\Modules\Notifications\Domain\Contracts;

interface OutboxWriter
{
    /** @param array<string, mixed> $payload */
    public function record(int $productId, string $deduplicationKey, string $aggregateId, string $eventType, array $payload): void;
}
