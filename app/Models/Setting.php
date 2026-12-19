<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value platform settings with a read-through cache.
 * The whole table is small, so it is cached as one map and busted on write.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public const UPDATED_AT = null;

    public const CREATED_AT = null;

    protected $fillable = ['key', 'value', 'updated_by'];

    private const CACHE_KEY = 'settings.all';

    /** @return array<string,string|null> */
    public static function all($columns = ['*']): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::query()->pluck('value', 'key')->all()
        );
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    public static function put(string $key, ?string $value, ?int $updatedBy = null): void
    {
        static::query()->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_by' => $updatedBy, 'updated_at' => now()]
        );

        Cache::forget(self::CACHE_KEY);
    }
}
