<?php

namespace App\Http\Middleware;

use App\Support\AccountContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds the AccountContext singleton from the authenticated user.
 *
 * Runs on every web request, authenticated or not. An unauthenticated
 * request gets AccountContext::none(), which scopes every query to zero
 * rows — so a route that forgets its auth middleware leaks nothing.
 */
class ResolveAccountContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = AccountContext::forUser($request->user());

        app()->instance(AccountContext::class, $context);

        // Defence in depth: Postgres RLS policies on the scoped tables read
        // this. Primary isolation is still the Eloquent global scope.
        if ($context->isSet() && config('database.default') === 'pgsql') {
            try {
                DB::statement(
                    "select set_config('app.user_id', ?, true)",
                    [(string) $context->userId]
                );
            } catch (\Throwable) {
                // A missing GUC must never take the request down.
            }
        }

        return $next($request);
    }
}
