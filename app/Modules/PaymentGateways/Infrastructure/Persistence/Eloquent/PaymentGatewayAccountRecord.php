<?php

namespace App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PaymentGatewayAccountRecord extends Model
{
    protected $table = 'payment_gateway_accounts';

    protected $guarded = [];

    protected $hidden = ['credentials_encrypted', 'configuration_encrypted'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'previous_credentials_expires_at' => 'datetime'];
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGatewayRecord::class, 'payment_gateway_id');
    }

    public function productAssignments(): HasMany
    {
        return $this->hasMany(ProductPaymentGatewayAccountRecord::class, 'payment_gateway_account_id');
    }

    public function currencies(): HasMany
    {
        return $this->hasMany(GatewayAccountCurrencyRecord::class, 'payment_gateway_account_id');
    }

    public function gatewayAccountCurrencies(): HasMany
    {
        return $this->currencies();
    }
}
