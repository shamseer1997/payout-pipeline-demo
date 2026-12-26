<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cash collected from an agent. Named after the business term,
 * not Laravel's collection class.
 */
class Collection extends Model
{
    use HasFactory;

    protected $fillable = ['agent_id', 'reference', 'amount', 'collected_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'collected_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
