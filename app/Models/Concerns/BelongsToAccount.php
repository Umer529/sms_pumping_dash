<?php

namespace App\Models\Concerns;

use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the AccountContext to every query on the model.
 *
 * Models using this trait must declare which columns carry ownership:
 *
 *     public static function scopeColumns(): array
 *     {
 *         return ['assigned_agent_id', 'assigned_client_id'];
 *     }
 *
 * Isolation is on by default and must be opted out of explicitly
 * (`withoutGlobalScope(AccountScope::class)`), so forgetting to scope a
 * query is not a way to leak rows.
 */
trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope(new AccountScope);
    }

    /**
     * Owner columns on this table, ORed together.
     *
     * @return list<string>
     */
    abstract public static function scopeColumns(): array;

    /** Escape hatch for admin tooling and console commands. */
    public function scopeAcrossAllAccounts(Builder $query): Builder
    {
        return $query->withoutGlobalScope(AccountScope::class);
    }
}
