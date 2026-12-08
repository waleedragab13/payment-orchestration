<?php

namespace App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class PaymentWebhookEventRecord extends Model
{
    protected $table = 'payment_webhook_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'signature_verified' => 'boolean',
            'processed_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }
}
