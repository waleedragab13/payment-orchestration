<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class PaymentCheckoutIdempotencyRecord extends Model
{
    protected $table = 'payment_checkout_idempotencies';

    protected $guarded = [];

    protected $hidden = ['response_encrypted', 'lock_token'];

    protected function casts(): array
    {
        return [
            'locked_until' => 'datetime',
            'provider_request_started_at' => 'datetime',
            'completed_at' => 'datetime',
            'unknown_at' => 'datetime',
        ];
    }
}
