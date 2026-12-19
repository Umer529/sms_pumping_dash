<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * SMS inbound message. Composite key (id, received_at) for partition pruning.
 * Partitioned by range(received_at) on received_at column.
 */
class SmsMessage extends Model
{
    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $table = 'sms_messages';

    protected $fillable = [
        'connection_id',
        'number_id',
        'msisdn',
        'message',
        'operator_ref',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'updated_at' => 'datetime',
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
