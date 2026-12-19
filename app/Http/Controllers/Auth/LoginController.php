<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Username + password login with an optional arithmetic captcha.
 *
 * Throttled at 5 attempts per minute per username+IP. Failures are
 * deliberately indistinguishable from each other so the form never reveals
 * whether a username exists.
 */
class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->intended('/');
        }

        return view('auth.login', [
            'captcha' => $this->makeCaptcha($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'username' => "Too many attempts. Try again in {$seconds} seconds.",
            ]);
        }

        $rules = [
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
        ];

        if ($this->captchaEnabled()) {
            $rules['captcha'] = ['required', 'numeric'];
        }

        $data = $request->validate($rules);

        if ($this->captchaEnabled()
            && (int) $data['captcha'] !== (int) $request->session()->get('captcha_answer')) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'captcha' => 'Incorrect answer.',
            ]);
        }

        $user = User::query()->where('username', $data['username'])->first();

        if (! $user || ! Auth::attempt(
            ['username' => $data['username'], 'password' => $data['password']],
            $request->boolean('remember')
        )) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            ActivityLog::record(
                $user?->getKey(),
                'login_failed',
                'username='.$data['username'],
                $request->ip()
            );

            throw ValidationException::withMessages([
                'username' => 'These credentials do not match our records.',
            ]);
        }

        // Authenticated, but a disabled account must not hold a session.
        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            RateLimiter::hit($key, self::DECAY_SECONDS);

            ActivityLog::record(
                $user->getKey(),
                'login_blocked',
                'account disabled',
                $request->ip()
            );

            throw ValidationException::withMessages([
                'username' => 'Account disabled.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->forget('captcha_answer');

        // Written without touching updated_at, so "last login" never looks
        // like a profile edit in the audit trail.
        DB::table('users')->where('id', $user->getKey())->update([
            'last_login_at' => now(),
            'last_ip' => $request->ip(),
        ]);

        ActivityLog::record($user->getKey(), 'login', 'role='.$user->role, $request->ip());

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $actorId = $request->user()?->getKey();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        ActivityLog::record($actorId, 'logout', null, $request->ip());

        return redirect()->route('login');
    }

    private function captchaEnabled(): bool
    {
        return (string) DB::table('settings')
            ->where('key', 'login_captcha')
            ->value('value') === '1';
    }

    /**
     * Arithmetic captcha. The answer lives in the session, never in a
     * hidden field, so it cannot be read off the page.
     *
     * @return array{question: string}|null
     */
    private function makeCaptcha(Request $request): ?array
    {
        if (! $this->captchaEnabled()) {
            $request->session()->forget('captcha_answer');

            return null;
        }

        $a = random_int(1, 9);
        $b = random_int(1, 9);

        $request->session()->put('captcha_answer', $a + $b);

        return ['question' => "What is {$a} + {$b} = ?"];
    }

    private function throttleKey(Request $request): string
    {
        return Str::lower((string) $request->input('username')).'|'.$request->ip();
    }
}
