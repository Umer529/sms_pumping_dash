<?php

namespace App\Services;

use App\Exceptions\AllocationLimitReached;
use App\Models\NumberAllocation;
use App\Models\NumberRange;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * What the WhatsApp bot answers. The Node daemon (wa-bot/) only relays:
 * it posts the sender's phone and text here and sends back the reply.
 * A sender is matched to an agent/client account by its phone digits.
 */
class WhatsappBot
{
    public const HELP = "*Commands*\n"
        . "RANGES - ranges with free numbers\n"
        . "GET <range> <count> - take numbers, e.g. GET PK Jazz 20\n"
        . "MYNUMBERS - numbers you hold\n"
        . 'HELP - this list';

    public function reply(string $phone, string $text): ?string
    {
        $phone = preg_replace('/\D/', '', $phone);
        $text = trim($text);

        if (strlen($phone) < 8 || $text === '') {
            return null;
        }

        // Every message costs a DB round trip; a sender flooding the bot gets silence.
        if (! RateLimiter::attempt('wa-bot:' . $phone, 20, fn () => true, 60)) {
            return null;
        }

        [$cmd, $rest] = array_pad(preg_split('/\s+/', $text, 2), 2, '');
        $cmd = strtolower($cmd);

        $user = User::whereIn('role', ['agent', 'client'])
            ->whereRaw("regexp_replace(coalesce(phone, ''), '[^0-9]', '', 'g') = ?", [$phone])
            ->first();

        if (! $user) {
            return $cmd === 'register'
                ? $this->register($phone, $rest)
                : "This WhatsApp number is not linked to an account.\nSend *REGISTER Your Name* to request an agent account.";
        }

        if (! $user->isActive()) {
            return "Your account *{$user->username}* is waiting for admin approval.";
        }

        return match ($cmd) {
            'ranges' => $this->ranges(),
            'get' => $this->get($user, $rest),
            'mynumbers', 'numbers' => $this->myNumbers($user),
            default => "Hi {$user->username}.\n\n" . self::HELP,
        };
    }

    private function register(string $phone, string $name): string
    {
        $name = Str::limit(trim(preg_replace('/\s+/', ' ', $name)), 100, '');

        if ($name === '') {
            return 'Send REGISTER followed by your name, e.g. REGISTER Ali Khan';
        }

        $manager = User::where('role', 'manager')->find((int) Setting::get('wa_signup_manager_id'));

        if (! $manager) {
            return 'Registration is closed right now.';
        }

        // The lock keeps two signups from both passing the last free slot of the cap.
        return Cache::lock('wa-bot:signup', 10)->block(5, function () use ($phone, $name, $manager) {
            $today = User::where('created_via', 'wa_bot')->where('created_at', '>=', now()->startOfDay())->count();

            if ($today >= (int) Setting::get('wa_daily_max_signups', '30')) {
                return "Today's registration limit has been reached. Please try again tomorrow.";
            }

            $username = User::where('username', 'wa' . $phone)->exists()
                ? 'wa' . $phone . '_' . Str::lower(Str::random(4))
                : 'wa' . $phone;
            $password = Str::password(12, symbols: false);

            User::create([
                'parent_id' => $manager->id,
                'role' => 'agent',
                'username' => $username,
                'password' => $password,
                'name' => $name,
                'phone' => $phone,
                'status' => 'disabled',
                'created_via' => 'wa_bot',
            ]);

            return "Account requested.\nUsername: *{$username}*\nPassword: *{$password}*\n\n"
                . 'It stays disabled until an admin approves it. Change the password after your first login.';
        });
    }

    private function ranges(): string
    {
        $free = DB::table('numbers')->where('status', 'free')
            ->select('range_id')->selectRaw('count(*) as c')->groupBy('range_id')
            ->pluck('c', 'range_id');

        $lines = NumberRange::where('active', true)->whereIn('id', $free->keys())
            ->orderBy('name')->limit(40)->get(['id', 'name'])
            ->map(fn ($r) => "#{$r->id} {$r->name} - {$free[$r->id]} free");

        return $lines->isEmpty() ? 'No free numbers right now.' : "*Ranges*\n" . $lines->implode("\n");
    }

    private function get(User $user, string $args): string
    {
        if ($user->role !== 'agent') {
            return 'Only agent accounts can take numbers.';
        }

        if (! preg_match('/^(.+?)\s+(\d{1,4})$/', trim($args), $m)) {
            return 'Use: GET <range name or #id> <count>, e.g. GET PK Jazz 20';
        }

        $key = ltrim($m[1], '#');
        $range = NumberRange::where('active', true)
            ->where(fn ($q) => ctype_digit($key)
                ? $q->where('id', (int) $key)
                : $q->whereRaw('lower(name) = ?', [Str::lower($key)]))
            ->first();

        if (! $range) {
            return "No active range called \"{$m[1]}\". Send RANGES to see them.";
        }

        $wanted = max(1, (int) $m[2]);
        [$cap, $held, $headroom] = AllocationService::selfServiceHeadroom($range, $user, $wanted);

        if ($headroom === 0) {
            return "You already hold {$held} number(s) from {$range->name}, the limit of {$cap} for this range.";
        }

        try {
            $given = (new AllocationService($range, $user, min($wanted, $headroom), allocatedBy: $user->id))->allocate();
        } catch (AllocationLimitReached $e) {
            return $e->getMessage();
        }

        if ($given === 0) {
            return "No free numbers left in {$range->name}.";
        }

        $msisdns = NumberAllocation::where('agent_id', $user->id)->latest('id')->value('msisdns') ?? [];

        return "*{$given} number(s) from {$range->name}*\n" . implode("\n", (array) $msisdns);
    }

    private function myNumbers(User $user): string
    {
        $rows = DB::table('numbers')
            ->join('number_ranges', 'number_ranges.id', '=', 'numbers.range_id')
            ->where($user->role === 'agent' ? 'numbers.assigned_agent_id' : 'numbers.client_id', $user->id)
            ->whereIn('numbers.status', ['assigned', 'in_use'])
            ->groupBy('number_ranges.name')->orderBy('number_ranges.name')
            ->selectRaw('number_ranges.name, count(*) as c')
            ->get();

        return $rows->isEmpty()
            ? 'You hold no numbers.'
            : "*Your numbers*\n" . $rows->map(fn ($r) => "{$r->name}: {$r->c}")->implode("\n");
    }
}
