<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\News;
use App\Models\Number;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The IMS-style dashboard, one view for every role.
 *
 * Volume comes from the SMS the viewer may see (AccountContext); "earnings"
 * is the viewer's own cut of that traffic: the house share for an admin,
 * the manager or agent payout for those roles. Clients have no payout
 * column on the platform, so they get volume only.
 */
class DashboardController extends Controller
{
    private const CHART_DAYS = 15;

    private const EARNINGS = [
        'admin' => 'admin_payout',
        'manager' => 'manager_payout',
        'agent' => 'agent_payout',
        'client' => 'client_payout',
    ];

    public function index(): View
    {
        $user = auth()->user();
        $context = app(AccountContext::class);
        $earn = self::EARNINGS[$user->role] ?? null;

        // SmsMessage carries no global scope, so the dashboard scopes it
        // here: admin sees everything, everyone else their own subtree.
        $sms = fn (): Builder => $context->constrain(SmsMessage::query(), ['manager_id', 'agent_id', 'client_id']);

        $today = now()->startOfDay();
        $tally = fn (Carbon $from, ?Carbon $to = null) => $sms()
            ->where('received_at', '>=', $from)
            ->when($to, fn ($w) => $w->where('received_at', '<', $to))
            ->selectRaw('count(*) as n' . ($earn ? ", coalesce(sum($earn), 0) as e" : ', 0 as e'))
            ->first();

        $t = $tally($today);
        $y = $tally($today->copy()->subDay(), $today);
        $w = $tally(now()->startOfWeek());
        $m = $tally(now()->startOfMonth());
        $d7 = $tally(now()->subDays(7));
        $d30 = $tally(now()->subDays(30));

        $children = User::where('parent_id', $user->id);

        return view('dashboard', [
            'user' => $user,
            'hasEarnings' => $earn !== null,
            'smsToday' => (int) $t->n,
            'smsWeek' => (int) $w->n,
            'smsYesterday' => (int) $y->n,
            'earnToday' => (float) $t->e,
            'earnWeek' => (float) $w->e,
            'earnMonth' => (float) $m->e,
            'smsTrend' => $this->trend((float) $d7->n, (float) $d30->n),
            'earnTrend' => $this->trend((float) $d7->e, (float) $d30->e),
            'balance' => $user->balance_cents / 100,
            'maturing' => (float) CreditNote::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'requested'])
                ->sum('amount'),
            'childCount' => $user->isAdmin() ? User::where('role', '!=', 'admin')->count() : $children->count(),
            'childLabel' => match ($user->role) {
                'admin' => 'Accounts',
                'manager' => 'My Agents',
                default => 'My Clients',
            },
            'numberCount' => Number::query()->count(),
            'chart' => $this->series($sms, $earn),
            'topPeople' => $this->topPeople($sms, $earn, $user),
            'topPeopleLabel' => $user->hasRole('agent') ? 'Top Clients' : 'Top Agents',
            'topRanges' => $this->topRanges($sms, $earn),
            'recent' => $user->hasRole('client')
                ? $sms()->orderByDesc('received_at')->limit(5)->get(['msisdn', 'cli', 'message', 'received_at'])
                : collect(),
            'news' => News::visibleTo($user)->orderByDesc('created_at')->limit(5)->get(),
        ]);
    }

    /**
     * Daily average over the last 7 days against the last 30, as a percentage
     * change. Null when there is no 30-day baseline to compare with.
     */
    private function trend(float $last7, float $last30): ?float
    {
        if ($last30 <= 0) {
            return null;
        }

        return round((($last7 / 7) / ($last30 / 30) - 1) * 100, 1);
    }

    /** @return list<array{day: string, label: string, sms: int, earn: float}> */
    private function series(\Closure $sms, ?string $earn): array
    {
        $from = now()->startOfDay()->subDays(self::CHART_DAYS - 1);

        $rows = $sms()
            ->where('received_at', '>=', $from)
            ->selectRaw("to_char(received_at at time zone 'UTC', 'YYYY-MM-DD') as day, count(*) as n"
                . ($earn ? ", coalesce(sum($earn), 0) as e" : ', 0 as e'))
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        // Every day appears, so a quiet day reads as zero rather than vanishing.
        return collect(range(0, self::CHART_DAYS - 1))
            ->map(function (int $i) use ($from, $rows) {
                $day = $from->copy()->addDays($i);
                $row = $rows[$day->format('Y-m-d')] ?? null;

                return [
                    'day' => $day->format('Y-m-d'),
                    'label' => $day->format('j'),
                    'sms' => (int) ($row->n ?? 0),
                    'earn' => (float) ($row->e ?? 0),
                ];
            })
            ->all();
    }

    private function topPeople(\Closure $sms, ?string $earn, User $user): \Illuminate\Support\Collection
    {
        $column = $user->hasRole('agent') ? 'client_id' : 'agent_id';

        if ($user->hasRole('client', 'test')) {
            return collect();
        }

        return $sms()
            ->join('users', 'users.id', '=', "sms_messages.$column")
            ->where('received_at', '>=', now()->subDays(30))
            ->groupBy('users.id', 'users.username')
            ->select('users.username as name', DB::raw('count(*) as sms'),
                DB::raw($earn ? "coalesce(sum(sms_messages.$earn), 0) as earn" : '0 as earn'))
            ->orderByDesc('sms')
            ->limit(5)
            ->get();
    }

    private function topRanges(\Closure $sms, ?string $earn): \Illuminate\Support\Collection
    {
        return $sms()
            ->join('number_ranges', 'number_ranges.id', '=', 'sms_messages.range_id')
            ->where('received_at', '>=', now()->subDays(30))
            ->groupBy('number_ranges.id', 'number_ranges.name')
            ->select('number_ranges.name as name', DB::raw('count(*) as sms'),
                DB::raw($earn ? "coalesce(sum(sms_messages.$earn), 0) as earn" : '0 as earn'))
            ->orderByDesc('sms')
            ->limit(5)
            ->get();
    }
}
