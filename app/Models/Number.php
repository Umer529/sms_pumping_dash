<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An allocatable MSISDN. Phase 7 adds the controller and export; this is
 * the scoped model the isolation guarantees are proven against.
 */
class Number extends Model
{
    /** @use HasFactory<\Database\Factories\NumberFactory> */
    use HasFactory, BelongsToAccount;

    protected $table = 'numbers';

    protected $fillable = [
        'range_id',
        'msisdn',
        'status',
        'assigned_agent_id',
        'assigned_client_id',
        'payment_term',
        'agent_payout',
        'allocated_at',
        'auto_unassign_at',
        'last_sms_at',
    ];

    protected function casts(): array
    {
        return [
            'allocated_at' => 'datetime',
            'auto_unassign_at' => 'datetime',
            'last_sms_at' => 'datetime',
            'count_reset_on' => 'date',
            'agent_payout' => 'decimal:4',
        ];
    }

    /**
     * A number is visible to whoever holds it, agent or client. Both
     * columns are ORed, so a client's number is also reachable by the
     * agent above it.
     *
     * @return list<string>
     */
    public static function scopeColumns(): array
    {
        return ['assigned_agent_id', 'assigned_client_id'];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_client_id');
    }

    public function range(): BelongsTo
    {
        return $this->belongsTo(NumberRange::class, 'range_id');
    }

    /** Alias matching the factory convention (model class → camelCase method). */
    public function numberRange(): BelongsTo
    {
        return $this->range();
    }
}
