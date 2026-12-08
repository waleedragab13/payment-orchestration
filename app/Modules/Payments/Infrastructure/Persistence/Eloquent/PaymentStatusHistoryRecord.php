<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class PaymentStatusHistoryRecord extends Model
{
    public $timestamps = false;

    protected $table = 'payment_status_history';

    protected $fillable = [
        'product_id', 'payment_intent_id', 'from_status', 'to_status', 'source',
        'correlation_id', 'provider_event_id', 'metadata', 'created_at',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }
}
