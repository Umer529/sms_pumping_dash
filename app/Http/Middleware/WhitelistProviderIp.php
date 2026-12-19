<?php

namespace App\Http\Middleware;

use App\Models\Connection;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WhitelistProviderIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        $connection = Connection::where('active', true)->first();

        if (!$connection) {
            return response('No active connection configured.', 403);
        }

        $allowed = $connection->getIps();

        if (!in_array($ip, $allowed, true)) {
            return response('Unauthorized IP.', 403);
        }

        $request->attributes->set('connection', $connection);

        return $next($request);
    }
}
