<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ResolveAccountContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Appended to the web group so it runs after session and auth:
        // the context needs $request->user() to already be resolved.
        $middleware->web(append: [
            ResolveAccountContext::class,
        ]);

        // Implicit route-model binding queries scoped models, so the context
        // must exist before SubstituteBindings resolves them.
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            ResolveAccountContext::class,
        );

        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
