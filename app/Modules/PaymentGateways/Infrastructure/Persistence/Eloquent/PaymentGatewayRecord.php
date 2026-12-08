<?php

namespace App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PaymentGatewayRecord extends Model
{
    protected $table = 'payment_gateways';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['capabilities' => 'array', 'metadata' => 'array'];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(PaymentGatewayAccountRecord::class, 'payment_gateway_id');
    }
}
