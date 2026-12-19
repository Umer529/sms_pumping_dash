<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * HTTP provider connection: webhook IP whitelist and alias map to range/provider.
 */
class Connection extends Model
{
    protected $fillable = [
        'name',
        'type',
        'provider_ips',
        'alias_map',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'provider_ips' => 'json',
            'alias_map' => 'json',
            'active' => 'boolean',
        ];
    }

    /** Parse comma-separated IPs into array. */
    public function getIps(): array
    {
        if (is_array($this->provider_ips)) {
            return $this->provider_ips;
        }

        return array_filter(array_map('trim', explode(',', (string) $this->provider_ips)));
    }

    /** Look up range/provider by alias. */
    public function resolveAlias(string $alias): ?array
    {
        if (!is_array($this->alias_map)) {
            return null;
        }

        return $this->alias_map[$alias] ?? null;
    }
}
