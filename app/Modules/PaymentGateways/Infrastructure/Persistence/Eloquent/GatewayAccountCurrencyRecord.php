<?php

namespace App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class GatewayAccountCurrencyRecord extends Model
{
    protected $table = 'gateway_account_currencies';

    public $incrementing = false;

    protected $guarded = [];
}
