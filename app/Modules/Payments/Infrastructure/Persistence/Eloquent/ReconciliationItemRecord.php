<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class ReconciliationItemRecord extends Model
{
    protected $table = 'reconciliation_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expected_amount' => 'string', 'actual_amount' => 'string', 'provider_amount' => 'string', 'evidence' => 'array', 'details' => 'array', 'resolved_at' => 'datetime'];
    }
}
