<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
