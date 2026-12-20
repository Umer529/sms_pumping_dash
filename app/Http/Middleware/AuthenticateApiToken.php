<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccountContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * REST API auth: the account's API token as a Bearer header. Header only, so
 * tokens never land in access logs. Admins are refused (the API is the
 * agent-panel view of one's own subtree), as are disabled accounts.
 * The account is then scoped exactly as it would be in the panel.
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();

        $user = strlen($token) >= 16
            ? User::where('api_token', $token)->whereIn('role', ['manager', 'agent', 'client'])->first()
            : null;

        if (! $user || $user->status !== 'active' || ! hash_equals((string) $user->api_token, $token)) {
            return response()->json(['error' => 'Invalid or missing API token.'], 401);
        }

        Auth::setUser($user);
        app()->instance(AccountContext::class, AccountContext::forUser($user));

        return $next($request);
    }
}
