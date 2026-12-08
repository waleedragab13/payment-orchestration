<?php

namespace App\Modules\Notifications\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class WebhookDeliveryRecord extends Model
{
    protected $table = 'webhook_deliveries';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_attempt_at' => 'datetime', 'next_attempt_at' => 'datetime', 'delivered_at' => 'datetime'];
    }
}
