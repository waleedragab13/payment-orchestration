<?php

namespace App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class ProductPaymentGatewayAccountRecord extends Model
{
    protected $table = 'product_payment_gateway_accounts';

    protected $guarded = [];
}
