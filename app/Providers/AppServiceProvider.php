<?php

namespace App\Providers;

use App\Models\NumberRange;
use App\Models\User;
use App\Policies\RangePolicy;
use App\Policies\UserPolicy;
use App\Support\AccountContext;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bound up front so any resolve before the middleware runs — console
        // commands, queued jobs, tests — gets the see-nothing context rather
        // than an unresolvable dependency.
        $this->app->singleton(AccountContext::class, fn () => AccountContext::none());
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);

        // RangePolicy's name does not match auto-discovery (NumberRangePolicy).
        Gate::policy(NumberRange::class, RangePolicy::class);

        // The panel's own pager; Laravel's Tailwind one follows the OS dark mode, not ours.
        Paginator::defaultView('vendor.pagination.zx');
        Paginator::defaultSimpleView('vendor.pagination.zx');
    }
}
