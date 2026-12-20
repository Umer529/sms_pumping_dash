<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The SMS Module reports: every detail record, the grouped summary, and the
 * per-agent, per-range and failed-only views. All five read sms_messages over
 * a date window and can export the same rows as CSV.
 */
class SmsReportController extends Controller
{
    /** Group-by key => [select expression, column label]. */
    private const GROUPS = [
        'date' => ["date(s.received_at)", 'Date'],
        'month' => ["to_char(s.received_at, 'YYYY-MM')", 'Month'],
        'range' => ['r.name', 'Range'],
        'agent' => ['a.username', 'Agent'],
        'manager' => ['m.username', 'Manager'],
        'number' => ['s.msisdn', 'Number'],
        'cli' => ['s.cli', 'CLI'],
    ];

    public function details(Request $request)
    {
        $rows = $this->detailQuery($request)
            ->orderByDesc('s.received_at')
            ->paginate((int) $request->input('per_page', 25))
            ->withQueryString();

        if ($request->input('export') === 'csv') {
            return $this->csv('sms_details', [
                'Date', 'Range', 'Number', 'CLI', 'Message', 'Provider', 'Manager', 'Agent',
                'Src', 'Status', 'Provider Rate', 'Manager Payout', 'Agent Payout', 'Admin Payout',
            ], $this->detailQuery($request)->orderByDesc('s.received_at')->limit(50000)->get()
                ->map(fn ($r) => [
                    $r->received_at, $r->range_name, $r->msisdn, $r->cli, $r->message, $r->provider,
                    $r->manager_name, $r->agent_name, $r->source, $r->status,
                    $r->provider_rate, $r->manager_payout, $r->agent_payout, $r->admin_payout,
                ]));
        }

        // Money is summed per currency, since a window can mix them.
        $totals = $this->detailQuery($request)
            ->reorder()
            ->groupBy('s.currency')
            ->select('s.currency', DB::raw('count(*) as sms'), DB::raw('sum(s.provider_rate) as provider_rate'),
                DB::raw('sum(s.manager_payout) as manager_payout'), DB::raw('sum(s.agent_payout) as agent_payout'),
                DB::raw('sum(s.admin_payout) as admin_payout'))
            ->get()
            ->keyBy('currency');

        return view('admin.sms.details', [
            'rows' => $rows,
            'totals' => $totals,
            'totalSms' => (int) $totals->sum('sms'),
        ] + $this->filterOptions($request));
    }

    public function summary(Request $request)
    {
        $groups = array_values(array_intersect(
            (array) $request->input('group_by', ['date']),
            array_keys(self::GROUPS)
        )) ?: ['date'];

        $query = $this->baseQuery($request);
        foreach ($groups as $g) {
            $query->addSelect(DB::raw(self::GROUPS[$g][0] . ' as g_' . $g))
                ->groupBy(DB::raw(self::GROUPS[$g][0]));
        }

        $rows = $query->addSelect(
            DB::raw('count(*) as sms'),
            DB::raw("count(*) filter (where s.status = 'delivered') as delivered"),
            DB::raw("count(*) filter (where s.status <> 'delivered') as failed"),
            DB::raw('sum(s.provider_rate) as provider_rate'),
            DB::raw('sum(s.manager_payout) as manager_payout'),
            DB::raw('sum(s.agent_payout) as agent_payout'),
            DB::raw('sum(s.admin_payout) as admin_payout'),
        )->orderByRaw(self::GROUPS[$groups[0]][0] . ' desc')->get();

        $labels = array_map(fn ($g) => self::GROUPS[$g][1], $groups);

        if ($request->input('export') === 'csv') {
            return $this->csv('sms_summary',
                [...$labels, 'SMS', 'Delivered', 'Failed', 'Provider Rate', 'Manager Payout', 'Agent Payout', 'Admin Payout'],
                $rows->map(fn ($r) => [
                    ...array_map(fn ($g) => $r->{'g_' . $g}, $groups),
                    $r->sms, $r->delivered, $r->failed,
                    $r->provider_rate, $r->manager_payout, $r->agent_payout, $r->admin_payout,
                ]));
        }

        return view('admin.sms.summary', [
            'rows' => $rows,
            'groups' => $groups,
            'labels' => $labels,
            'messagesInRange' => (int) $rows->sum('sms'),
        ] + $this->filterOptions($request));
    }

    public function agentStats(Request $request)
    {
        [$from, $to] = $this->window($request);
        $agentId = (int) $request->input('agent_id');

        $stats = DB::table('sms_messages')
            ->selectRaw(<<<'SQL'
                agent_id,
                count(*) as sms,
                count(*) filter (where status = 'delivered') as delivered,
                count(*) filter (where status <> 'delivered') as failed,
                count(distinct number_id) as numbers_used,
                count(distinct range_id) as ranges,
                sum(provider_rate) as provider_rate,
                sum(manager_payout) as manager_payout,
                sum(agent_payout) as agent_payout,
                sum(admin_payout) as admin_payout
            SQL)
            ->whereNotNull('agent_id')
            ->whereBetween('received_at', [$from, $to])
            ->groupBy('agent_id')
            ->get()
            ->keyBy('agent_id');

        $agents = User::where('role', 'agent')
            ->when($agentId, fn ($w) => $w->where('id', $agentId))
            ->with('parent:id,username,role')
            ->addSelect(['numbers_count' => DB::table('numbers')->selectRaw('count(*)')
                ->whereColumn('assigned_agent_id', 'users.id')])
            ->orderBy('username')
            ->get()
            ->sortByDesc(fn ($a) => (int) ($stats[$a->id]->sms ?? 0))
            ->values();

        if ($request->input('export') === 'csv') {
            return $this->csv('agent_sms_stats', [
                'Agent', 'Manager', 'Company', 'Numbers', 'SMS', 'Delivered', 'Failed',
                'Numbers Used', 'Ranges', 'Provider Rate', 'Manager Payout', 'Agent Payout', 'Admin Payout',
            ], $agents->map(function ($a) use ($stats) {
                $s = $stats[$a->id] ?? null;
                return [
                    $a->username, $a->parent?->role === 'manager' ? $a->parent->username : '', $a->company,
                    $a->numbers_count, (int) ($s->sms ?? 0), (int) ($s->delivered ?? 0), (int) ($s->failed ?? 0),
                    (int) ($s->numbers_used ?? 0), (int) ($s->ranges ?? 0),
                    (float) ($s->provider_rate ?? 0), (float) ($s->manager_payout ?? 0),
                    (float) ($s->agent_payout ?? 0), (float) ($s->admin_payout ?? 0),
                ];
            }));
        }

        $perPage = (int) $request->input('per_page', 25);

        return view('admin.sms.agent-stats', [
            'agents' => $agents->forPage((int) $request->input('page', 1), $perPage),
            'total' => $agents->count(),
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'agentId' => $agentId,
            'agentOptions' => User::where('role', 'agent')->orderBy('username')->get(['id', 'username']),
        ]);
    }

    public function rangeStats(Request $request)
    {
        [$from, $to] = $this->window($request);
        $rangeId = (int) $request->input('range_id');

        $stats = DB::table('sms_messages')
            ->selectRaw(<<<'SQL'
                range_id,
                count(*) as sms,
                count(*) filter (where status = 'delivered') as delivered,
                count(*) filter (where status <> 'delivered') as failed,
                count(distinct number_id) as numbers_used,
                count(distinct agent_id) as agents,
                sum(agent_payout) as agent_payout,
                sum(admin_payout) as admin_payout
            SQL)
            ->whereNotNull('range_id')
            ->whereBetween('received_at', [$from, $to])
            ->groupBy('range_id')
            ->get()
            ->keyBy('range_id');

        $ranges = NumberRange::when($rangeId, fn ($w) => $w->where('id', $rangeId))
            ->withCount('numbers')
            ->orderBy('name')
            ->get()
            ->sortByDesc(fn ($r) => (int) ($stats[$r->id]->sms ?? 0))
            ->values();

        if ($request->input('export') === 'csv') {
            return $this->csv('range_sms_stats', [
                'Range', 'Country', 'Operator', 'Numbers', 'SMS', 'Delivered', 'Failed',
                'Numbers Used', 'Agents', 'Agent Payout', 'Admin Payout',
            ], $ranges->map(function ($r) use ($stats) {
                $s = $stats[$r->id] ?? null;
                return [
                    $r->name, $r->country_name, $r->operator, $r->numbers_count,
                    (int) ($s->sms ?? 0), (int) ($s->delivered ?? 0), (int) ($s->failed ?? 0),
                    (int) ($s->numbers_used ?? 0), (int) ($s->agents ?? 0),
                    (float) ($s->agent_payout ?? 0), (float) ($s->admin_payout ?? 0),
                ];
            }));
        }

        $perPage = (int) $request->input('per_page', 25);

        return view('admin.sms.range-stats', [
            'ranges' => $ranges->forPage((int) $request->input('page', 1), $perPage),
            'total' => $ranges->count(),
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'rangeId' => $rangeId,
            'rangeOptions' => NumberRange::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function failed(Request $request)
    {
        $query = $this->detailQuery($request)->where('s.status', '<>', 'delivered');

        if ($request->input('export') === 'csv') {
            return $this->csv('failed_sms', ['Date', 'Number', 'CLI', 'SMS Message'],
                (clone $query)->orderByDesc('s.received_at')->limit(50000)->get()
                    ->map(fn ($r) => [$r->received_at, $r->msisdn, $r->cli, $r->message]));
        }

        [$from, $to] = $this->window($request);

        return view('admin.sms.failed', [
            'rows' => $query->orderByDesc('s.received_at')
                ->paginate((int) $request->input('per_page', 25))
                ->withQueryString(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    /** from/to defaulting to today, as the panel's date boxes do. */
    private function window(Request $request): array
    {
        return [
            $request->input('from') ?: now()->startOfDay()->format('Y-m-d H:i:s'),
            $request->input('to') ?: now()->endOfDay()->format('Y-m-d H:i:s'),
        ];
    }

    /** sms_messages joined to range/manager/agent, with every filter applied. */
    private function baseQuery(Request $request)
    {
        [$from, $to] = $this->window($request);

        return DB::table('sms_messages as s')
            ->leftJoin('number_ranges as r', 'r.id', '=', 's.range_id')
            ->leftJoin('users as m', 'm.id', '=', 's.manager_id')
            ->leftJoin('users as a', 'a.id', '=', 's.agent_id')
            ->whereBetween('s.received_at', [$from, $to])
            ->when($request->filled('range_id'), fn ($w) => $w->where('s.range_id', (int) $request->range_id))
            ->when($request->filled('agent_id'), fn ($w) => $w->where('s.agent_id', (int) $request->agent_id))
            ->when($request->filled('manager_id'), fn ($w) => $w->where('s.manager_id', (int) $request->manager_id))
            ->when($request->filled('number'), fn ($w) => $w->where('s.msisdn', 'ilike', '%' . $request->number . '%'))
            ->when($request->filled('cli'), fn ($w) => $w->where('s.cli', 'ilike', '%' . $request->cli . '%'))
            ->when($request->filled('status'), fn ($w) => $w->where('s.status', $request->status))
            ->when($request->filled('source'), fn ($w) => $w->where('s.source', $request->source));
    }

    private function detailQuery(Request $request)
    {
        return $this->baseQuery($request)->select(
            's.*', 'r.name as range_name', 'm.username as manager_name', 'a.username as agent_name'
        );
    }

    private function filterOptions(Request $request): array
    {
        [$from, $to] = $this->window($request);

        return [
            'from' => $from,
            'to' => $to,
            'rangeOptions' => NumberRange::orderBy('name')->get(['id', 'name']),
            'agentOptions' => User::where('role', 'agent')->orderBy('username')->get(['id', 'username']),
            'managerOptions' => User::where('role', 'manager')->orderBy('username')->get(['id', 'username']),
        ];
    }

    /** @param iterable<array<int, mixed>> $rows */
    private function csv(string $name, array $header, iterable $rows)
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$name}.csv\"",
        ]);
    }
}
