<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    // period_start / period_end stay plain Y-m-d strings (no date cast), so the
    // updateOrCreate lookup matches what is stored on every database driver.

    protected $fillable = [
        'agent_id', 'period_start', 'period_end', 'sales_count', 'sales_total',
        'commission_total', 'collections_total', 'balance_due', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'sales_count' => 'integer',
            'sales_total' => 'integer',
            'commission_total' => 'integer',
            'collections_total' => 'integer',
            'balance_due' => 'integer',
            'generated_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
