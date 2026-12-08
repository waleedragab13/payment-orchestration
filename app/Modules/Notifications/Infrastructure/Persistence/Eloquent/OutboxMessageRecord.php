<?php

namespace App\Modules\Notifications\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class OutboxMessageRecord extends Model
{
    protected $table = 'outbox_messages';

    protected $fillable = [
        'event_id', 'product_id', 'deduplication_key', 'aggregate_type', 'aggregate_id',
        'event_type', 'payload', 'status', 'attempt_count', 'max_attempts', 'available_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'available_at' => 'datetime'];
    }
}
