<?php

namespace App\Modules\Products\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['public_id', 'code', 'name', 'description', 'status', 'allowed_callback_urls', 'metadata'];

    protected function casts(): array
    {
        return [
            'allowed_callback_urls' => 'array',
            'metadata' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived' || $this->archived_at !== null;
    }
}
