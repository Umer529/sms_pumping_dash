<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a connection's event log: binds, listens, stops, MO traffic
 * and errors. Written by Connection::log(); never updated after insert.
 */
class ConnectionLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['connection_id', 'level', 'event', 'message', 'remote_ip'];

    public const LEVELS = ['info', 'warn', 'error', 'debug'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class);
    }
}
