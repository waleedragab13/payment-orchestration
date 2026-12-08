<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class IdempotencyKeyRecord extends Model
{
    protected $table = 'idempotency_keys';

    protected $fillable = [
        'product_id', 'client_scope', 'key', 'request_hash', 'payment_intent_id', 'status',
        'response_status', 'response_body', 'lock_token', 'locked_at', 'locked_until',
        'attempt_count', 'last_attempt_at', 'last_error', 'completed_at', 'failed_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['response_body' => 'array', 'locked_at' => 'datetime', 'locked_until' => 'datetime', 'last_attempt_at' => 'datetime', 'completed_at' => 'datetime', 'failed_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
