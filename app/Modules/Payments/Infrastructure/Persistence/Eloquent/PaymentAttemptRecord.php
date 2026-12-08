<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class PaymentAttemptRecord extends Model
{
    protected $table = 'payment_attempts';

    protected $fillable = [
        'public_id', 'product_id', 'payment_intent_id', 'payment_gateway_account_id',
        'attempt_number', 'amount', 'currency_code', 'status', 'failure_code',
        'failure_message', 'request_metadata', 'response_metadata', 'provider_checkout_reference',
        'provider_transaction_reference', 'provider_intention_id', 'provider_order_id', 'checkout_url',
        'checkout_url_encrypted', 'provider_request_started_at', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'string', 'request_metadata' => 'array', 'response_metadata' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntentRecord::class, 'payment_intent_id');
    }

    public function money(): Money
    {
        $minorUnits = (int) DB::table('currencies')->where('code', $this->currency_code)->value('minor_units');

        return new Money((string) $this->amount, $this->currency_code, $minorUnits);
    }

    public function checkoutUrl(): ?string
    {
        if ($this->checkout_url_encrypted === null) {
            return $this->checkout_url;
        }

        try {
            return Crypt::decryptString($this->checkout_url_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
