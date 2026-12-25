<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// The site answers on the domain (HTTPS) and on the bare IP (plain HTTP).
// A "secure" cookie never comes back over HTTP, so mark cookies secure only on HTTPS visits.
class SecureCookiesOnHttps
{
    public function handle(Request $request, Closure $next)
    {
        config(['session.secure' => $request->isSecure()]);

        return $next($request);
    }
}
