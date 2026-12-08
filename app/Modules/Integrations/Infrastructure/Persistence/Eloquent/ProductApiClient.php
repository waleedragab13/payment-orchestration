<?php

namespace App\Modules\Integrations\Infrastructure\Persistence\Eloquent;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProductApiClient extends Model
{
    protected $table = 'product_api_clients';

    protected $fillable = [
        'public_id',
        'product_id',
        'oauth_client_id',
        'name',
        'scopes',
        'status',
        'revoked_at',
        'disabled_at',
        'last_used_at',
        'last_rotated_at',
        'credential_version',
        'expires_at',
        'metadata',
    ];

    protected $hidden = ['oauth_client_id'];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'metadata' => 'array',
            'revoked_at' => 'datetime',
            'disabled_at' => 'datetime',
            'last_used_at' => 'datetime',
            'last_rotated_at' => 'datetime',
            'expires_at' => 'datetime',
            'credential_version' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query
            ->where('status', 'active')
            ->whereNull('revoked_at')
            ->whereNull('disabled_at')
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('product', fn (Builder $query): Builder => $query->active());
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && $this->revoked_at === null
            && $this->disabled_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && $this->product?->status === 'active'
            && $this->product?->archived_at === null;
    }

    /** @return list<string> */
    public function permittedScopes(): array
    {
        return array_values(array_filter($this->scopes ?? [], 'is_string'));
    }
}
