@extends('layouts.zenix')

@section('title', 'Agent Performance')

@push('styles')
    <style>
        .perf-search { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .zx-form.perf-search input, .zx-form.perf-search select { width: auto; min-width: 180px; }
        .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
            padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
        .show-records select { width: auto; }
        .pct { background: #e7f6ec; color: #15803d; font-weight: 700; padding: 3px 8px; border-radius: 3px; font-size: 12px; }
        .pct.low { background: #fdecec; color: #b42318; }
    </style>
@endpush

@section('content')
<p class="info-lead">Performance of every agent account over the selected period: traffic, delivery quality,
numbers in use and payout.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form perf-search">
            <input type="text" name="from" value="{{ $from }}" placeholder="From (YYYY-MM-DD HH:MM:SS)">
            <input type="text" name="to" value="{{ $to }}" placeholder="To (YYYY-MM-DD HH:MM:SS)">
            <select name="agent_id">
                <option value="">All Agents</option>
                @foreach ($agentOptions as $ao)
                    <option value="{{ $ao->id }}" @selected($agentId === $ao->id)>{{ $ao->username }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
            <button class="zx-btn orange" name="export" value="csv">Export CSV</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Agent Performance</div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            @foreach ([25, 50, 100] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($agents->isEmpty())
        <div class="zx-empty">No agents found for this filter.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Agent</th><th>Company</th><th class="num">Numbers</th><th class="num">Clients</th>
                    <th class="num">SMS</th><th class="num">Delivered</th><th class="num">Failed</th>
                    <th>Success %</th><th class="num">Active Numbers</th><th class="num">Ranges</th>
                    <th class="num">Agent Payout</th><th class="num">Admin Payout</th><th>Last SMS</th><th>Status</th>
                </tr>
                @foreach ($agents as $a)
                    @php($s = $stats[$a->id] ?? null)
                    @php($sms = (int) ($s->sms ?? 0))
                    <tr>
                        <td style="font-weight:600">{{ $a->username }}</td>
                        <td>{{ $a->company ?: '-' }}</td>
                        <td class="num">{{ number_format($a->numbers_count) }}</td>
                        <td class="num">{{ $a->clients_count }}</td>
                        <td class="num" style="font-weight:700">{{ number_format($sms) }}</td>
                        <td class="num">{{ number_format((int) ($s->delivered ?? 0)) }}</td>
                        <td class="num">{{ (int) ($s->failed ?? 0) }}</td>
                        <td>
                            @if ($sms)
                                @php($pct = (int) round(($s->delivered / $sms) * 100))
                                <span class="pct {{ $pct < 90 ? 'low' : '' }}">{{ $pct }}%</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="num">{{ (int) ($s->active_numbers ?? 0) }}</td>
                        <td class="num">{{ (int) ($s->ranges ?? 0) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->agent_payout ?? 0), 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->admin_payout ?? 0), 2) }}</td>
                        <td>{{ $s?->last_sms ? \Illuminate\Support\Carbon::parse($s->last_sms)->format('Y-m-d H:i:s') : '-' }}</td>
                        <td><span class="badge {{ $a->status === 'active' ? 'delivered' : 'disabled' }}">{{ ucfirst($a->status) }}</span></td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $agents->count() }} of {{ $total }} entries</div>
    @endif
</div>
@endsection
