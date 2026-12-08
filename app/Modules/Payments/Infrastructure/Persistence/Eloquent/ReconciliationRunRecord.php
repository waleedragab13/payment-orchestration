<?php

namespace App\Modules\Payments\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ReconciliationRunRecord extends Model
{
    protected $table = 'reconciliation_runs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['period_started_at' => 'datetime', 'period_ended_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'summary' => 'array'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReconciliationItemRecord::class, 'reconciliation_run_id');
    }
}
