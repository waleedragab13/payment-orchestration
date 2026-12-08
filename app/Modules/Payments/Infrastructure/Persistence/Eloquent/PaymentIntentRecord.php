<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

final class PaymentIntentRecord extends Model
{
    protected $table = 'payment_intents';

    protected $fillable = [
        'public_id', 'product_id', 'source_subdomain', 'external_reference',
        'amount', 'currency_code', 'status', 'description', 'metadata', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'string', 'metadata' => 'array', 'expires_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttemptRecord::class, 'payment_intent_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(PaymentStatusHistoryRecord::class, 'payment_intent_id');
    }

    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('product_id', $productId);
    }

    public function money(): Money
    {
        $minorUnits = (int) DB::table('currencies')->where('code', $this->currency_code)->value('minor_units');

        return new Money((string) $this->amount, $this->currency_code, $minorUnits);
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'external_reference' => $this->external_reference,
            'amount' => $this->money()->amount,
            'currency' => $this->currency_code,
            'status' => $this->status,
            'description' => $this->description,
            'metadata' => $this->metadata ?? [],
            'source_subdomain' => $this->source_subdomain,
            'expires_at' => $this->expires_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
