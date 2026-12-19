<?php

namespace App\Models\Concerns;

use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope that narrows every query on a BelongsToAccount model to the
 * rows the current AccountContext owns.
 *
 * Resolved per query rather than captured at boot, so a context swap mid
 * request (console commands, tests, queue workers) is picked up correctly.
 */
class AccountScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app()->bound(AccountContext::class)
            ? app(AccountContext::class)
            : AccountContext::none();

        if ($context->seesEverything()) {
            return;
        }

        /** @var list<string> $columns */
        $columns = $model::scopeColumns();

        $context->constrain($builder, $columns);
    }
}
