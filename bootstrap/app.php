<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ResolveAccountContext;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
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
        // Caddy terminates HTTPS and is the only way in (nginx has no public port), so its X-Forwarded-* headers are trusted.
        $middleware->trustProxies(at: '*');

        // Appended to the web group so it runs after session and auth:
        // the context needs $request->user() to already be resolved.
        $middleware->web(append: [
            ResolveAccountContext::class,
        ]);

        // Before the cookie and session middleware, which read session.secure.
        $middleware->web(prepend: [\App\Http\Middleware\SecureCookiesOnHttps::class]);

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
        // 419: the form outlived its session (a tab left open past SESSION_LIFETIME).
        // Logging out was the goal anyway, so finish it; any other form reloads with a note instead of an error page.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            if ($request->routeIs('logout')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }

            return redirect()->back()
                ->withInput($request->except('password', 'password_confirmation', 'captcha', '_token'))
                ->withErrors(['session' => 'Your session expired. Please try again.']);
        });
    })->create();
