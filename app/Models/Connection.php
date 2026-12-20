<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A provider link: SMPP (server/client), HTTP receive/send, or CR API.
 * ip_whitelist guards inbound webhooks; field_map aliases payload keys
 * (and range aliases) to platform ids.
 */
class Connection extends Model
{
    protected $fillable = [
        'kind',
        'name',
        'mode',
        'host',
        'port',
        'system_id',
        'password',
        'bind_type',
        'ip_whitelist',
        'url',
        'headers',
        'field_map',
        'poll_seconds',
        'owner_id',
        'state',
        'enabled',
        'last_error',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'ip_whitelist' => 'array',
            'headers' => 'array',
            'field_map' => 'array',
            'enabled' => 'boolean',
            'last_hit_at' => 'datetime',
        ];
    }

    /** "receive/server", "send/client" — as the log lines and summary strip read. */
    public function directionLabel(): string
    {
        $direction = str_contains((string) $this->kind, 'send') ? 'send' : 'receive';

        return $direction . '/' . ($this->mode ?? 'server');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ConnectionLog::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Append one line to this connection's event log. An error level also
     * becomes the row's last_error, which the list page reveals.
     */
    public function log(string $event, string $message, string $level = 'info', ?string $remoteIp = null): ConnectionLog
    {
        if ($level === 'error') {
            $this->forceFill(['last_error' => $message])->save();
        }

        return $this->logs()->create([
            'level' => $level,
            'event' => $event,
            'message' => $message,
            'remote_ip' => $remoteIp,
        ]);
    }

    /** Whitelisted provider IPs. */
    public function getIps(): array
    {
        return is_array($this->ip_whitelist) ? array_values($this->ip_whitelist) : [];
    }

    /** Look up range/provider by alias in field_map. */
    public function resolveAlias(string $alias): ?array
    {
        $map = $this->field_map;

        return is_array($map) ? ($map[$alias] ?? null) : null;
    }
}
