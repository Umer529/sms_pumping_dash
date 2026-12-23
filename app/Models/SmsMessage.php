<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * SMS inbound message. Composite key (id, received_at) for partition pruning.
 * Partitioned by range(received_at) monthly.
 */
class SmsMessage extends Model
{
    public $timestamps = false;

    protected $table = 'sms_messages';

    protected $fillable = [
        'msisdn',
        'cli',
        'message',
        'provider',
        'source',
        'status',
        'reject_reason',
        'range_id',
        'number_id',
        'manager_id',
        'agent_id',
        'client_id',
        'provider_rate',
        'manager_payout',
        'agent_payout',
        'client_payout',
        'admin_payout',
        'currency',
        'received_at',
    ];

    protected static function booted(): void
    {
        // Every ingest path creates through the model, so this one hook covers them all.
        static::created(fn (self $sms) => \App\Jobs\PushHttpSend::fanOut($sms));
    }

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'provider_rate' => 'decimal:4',
            'manager_payout' => 'decimal:4',
            'agent_payout' => 'decimal:4',
            'client_payout' => 'decimal:4',
            'admin_payout' => 'decimal:4',
        ];
    }

    /**
     * Find a message by composite key (id, received_at).
     * Required because partitioned table's PK is (id, received_at).
     */
    public static function findForDate(int $id, \DateTimeInterface $date): ?self
    {
        return static::where('id', $id)
            ->whereDate('received_at', $date->format('Y-m-d'))
            ->first();
    }

    /** Query messages for a date range. */
    public function scopeForPeriod(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return $query->whereBetween('received_at', [$from, $to]);
    }
}
