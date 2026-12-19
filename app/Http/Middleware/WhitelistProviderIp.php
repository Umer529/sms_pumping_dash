<?php

namespace App\Http\Middleware;

use App\Models\Connection;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the HTTP receive webhook: the caller's IP must be whitelisted on an
 * enabled http_receive connection. Runs before any payload parsing.
 */
class WhitelistProviderIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        $connection = Connection::where('kind', 'http_receive')
            ->where('enabled', true)
            ->get()
            ->first(fn (Connection $c) => in_array($ip, $c->getIps(), true));

        if (!$connection) {
            return response('Forbidden.', 403);
        }

        $request->attributes->set('connection', $connection);

        return $next($request);
    }
}
