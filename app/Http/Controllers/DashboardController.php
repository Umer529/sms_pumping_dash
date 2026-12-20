<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\News;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $context = app(AccountContext::class);

        // SmsMessage carries no global scope, so the dashboard scopes it
        // here: admin sees everything, everyone else their own subtree.
        $sms = fn (): Builder => $context->constrain(
            SmsMessage::query(),
            ['manager_id', 'agent_id', 'client_id']
        );

        $data = [
            'user' => $user,
            'todaySms' => $sms()->where('received_at', '>=', now()->startOfDay())->count(),
            'weekSms' => $sms()->where('received_at', '>=', now()->subDays(7))->count(),
            'monthSms' => $sms()->where('received_at', '>=', now()->subDays(30))->count(),
            'latestSms' => $sms()->orderByDesc('received_at')->limit(10)->get(),
            'agentNames' => [],
            'news' => News::visibleTo($user)->orderByDesc('created_at')->limit(5)->get(),
        ];

        if ($user->isAdmin()) {
            $roles = User::query()
                ->select('role', DB::raw('count(*) as n'))
                ->groupBy('role')
                ->pluck('n', 'role');

            $data += [
                'agentAccounts' => (int) ($roles['agent'] ?? 0),
                'clientAccounts' => (int) ($roles['client'] ?? 0),
                'testAccounts' => (int) ($roles['test'] ?? 0),
                'smppUp' => Connection::where('kind', 'like', 'smpp%')
                    ->where('enabled', true)
                    ->whereIn('state', ['listening', 'bound'])
                    ->count(),
                'httpEnabled' => Connection::where('kind', 'http_receive')
                    ->where('enabled', true)
                    ->count(),
                'totalSms' => SmsMessage::count(),
                'topAgents' => SmsMessage::query()
                    ->join('users', 'users.id', '=', 'sms_messages.agent_id')
                    ->where('received_at', '>=', now()->subDays(30))
                    ->groupBy('users.id', 'users.username')
                    ->select('users.username', DB::raw('count(*) as sms'), DB::raw('sum(agent_payout) as payout'))
                    ->orderByDesc('sms')
                    ->limit(5)
                    ->get(),
            ];
        }

        // Agent names for the latest-SMS table without an N+1.
        $agentIds = $data['latestSms']->pluck('agent_id')->filter()->unique();
        if ($agentIds->isNotEmpty()) {
            $data['agentNames'] = User::whereIn('id', $agentIds)->pluck('username', 'id')->all();
        }

        return view('dashboard', $data);
    }
}
