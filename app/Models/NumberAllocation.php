<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log of allocation requests: requested count, given count, payment terms, etc.
 * Used for weekly-limit tracking and billing records.
 */
class NumberAllocation extends Model
{
    /** The table has allocated_at only; no Eloquent timestamp columns. */
    public $timestamps = false;

    protected $fillable = [
        'range_id',
        'agent_id',
        'requested',
        'given',
        'payment_term',
        'agent_payout',
        'auto_unassign_days',
        'filename',
        'msisdns',
        'allocated_by',
        'allocated_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'allocated_at' => 'datetime',
            'released_at' => 'datetime',
            'agent_payout' => 'decimal:4',
            'msisdns' => 'array',
        ];
    }

    public function range(): BelongsTo
    {
        return $this->belongsTo(NumberRange::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }
}
