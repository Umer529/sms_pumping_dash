<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use App\Support\AccountContext;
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

        // Models for the remaining policies arrive in later phases; they are
        // registered alongside the model that owns them.
    }
}
