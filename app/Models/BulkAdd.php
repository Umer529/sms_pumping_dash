<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One agent-to-client bulk hand-out of the agent's own numbers. */
class BulkAdd extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'agent_id', 'client_id', 'range_names', 'client_rate', 'payment_term', 'requested', 'given', 'msisdns',
    ];

    protected function casts(): array
    {
        return [
            'msisdns' => 'array',
            'client_rate' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }
}
