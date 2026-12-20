<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentPerformanceController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from') ?: now()->subDays(30)->startOfDay()->format('Y-m-d H:i:s');
        $to = $request->input('to') ?: now()->endOfDay()->format('Y-m-d H:i:s');
        $agentId = (int) $request->input('agent_id');

        $stats = DB::table('sms_messages')
            ->selectRaw(<<<'SQL'
                agent_id,
                count(*) as sms,
                count(*) filter (where status = 'delivered') as delivered,
                count(*) filter (where status <> 'delivered') as failed,
                count(distinct number_id) as active_numbers,
                count(distinct range_id) as ranges,
                sum(agent_payout) as agent_payout,
                sum(admin_payout) as admin_payout,
                max(received_at) as last_sms
            SQL)
            ->whereNotNull('agent_id')
            ->whereBetween('received_at', [$from, $to])
            ->groupBy('agent_id')
            ->get()
            ->keyBy('agent_id');

        $agents = User::where('role', 'agent')
            ->when($agentId, fn ($w) => $w->where('id', $agentId))
            ->withCount(['children as clients_count' => fn ($w) => $w->where('role', 'client')])
            ->addSelect([
                'numbers_count' => DB::table('numbers')->selectRaw('count(*)')
                    ->whereColumn('assigned_agent_id', 'users.id'),
            ])
            ->orderBy('username')
            ->get()
            ->sortByDesc(fn ($a) => (int) ($stats[$a->id]->sms ?? 0))
            ->values();

        if ($request->input('export') === 'csv') {
            return $this->csv($agents, $stats);
        }

        return view('admin.accounts.performance', [
            'agents' => $agents->forPage((int) $request->input('page', 1), (int) $request->input('per_page', 25)),
            'total' => $agents->count(),
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'agentId' => $agentId,
            'agentOptions' => User::where('role', 'agent')->orderBy('username')->get(['id', 'username']),
        ]);
    }

    private function csv($agents, $stats)
    {
        $lines = ['Agent,Company,Numbers,Clients,SMS,Delivered,Failed,Success %,Active Numbers,Ranges,Agent Payout,Admin Payout,Last SMS,Status'];
        foreach ($agents as $a) {
            $s = $stats[$a->id] ?? null;
            $sms = (int) ($s->sms ?? 0);
            $lines[] = implode(',', [
                $a->username,
                $a->company ?? '',
                $a->numbers_count,
                $a->clients_count,
                $sms,
                (int) ($s->delivered ?? 0),
                (int) ($s->failed ?? 0),
                $sms ? round(($s->delivered / $sms) * 100) . '%' : '-',
                (int) ($s->active_numbers ?? 0),
                (int) ($s->ranges ?? 0),
                number_format((float) ($s->agent_payout ?? 0), 2),
                number_format((float) ($s->admin_payout ?? 0), 2),
                $s->last_sms ?? '',
                $a->status,
            ]);
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="agent_performance.csv"',
        ]);
    }
}
