@extends('layouts.zenix')

@section('title', 'Summary SMS Reports')

@push('styles')
    @include('admin.sms._tools_style')
    <style>
        .grp-box { display: flex; gap: 14px; align-items: flex-start; margin-top: 12px; }
        .grp-box .f { font-weight: 700; min-width: 90px; padding-top: 2px; }
        .grp-list label { display: block; font-weight: 400; margin-bottom: 10px; }
        .sum-head { color: var(--ink-3); font-weight: 400; font-size: 12px; }
    </style>
@endpush

@section('content')
<p class="info-lead">Aggregated SMS totals. Tick one or more <strong>Group By</strong> boxes to slice the data -
including by <strong>Manager</strong>, to see what each manager's agents brought in. Client payouts are an
agent-side figure and are not reported here.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form">
            <div class="rep-filter">
                <input type="text" name="from" value="{{ $from }}" placeholder="From">
                <input type="text" name="to" value="{{ $to }}" placeholder="To">
                <select name="range_id">
                    <option value="">All Ranges</option>
                    @foreach ($rangeOptions as $r)
                        <option value="{{ $r->id }}" @selected((int) request('range_id') === $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
                <select name="agent_id">
                    <option value="">All Agents</option>
                    @foreach ($agentOptions as $a)
                        <option value="{{ $a->id }}" @selected((int) request('agent_id') === $a->id)>{{ $a->username }}</option>
                    @endforeach
                </select>
                <input type="text" name="number" value="{{ request('number') }}" placeholder="Search Number">
            </div>
            <div class="grp-box">
                <span class="f">Group By :</span>
                <div class="grp-list">
                    @foreach (['date' => 'Date', 'month' => 'Month', 'range' => 'Range', 'agent' => 'Agent',
                               'manager' => 'Manager', 'number' => 'Number', 'cli' => 'CLI'] as $key => $label)
                        <label><input type="checkbox" name="group_by[]" value="{{ $key }}"
                            @checked(in_array($key, $groups, true))> {{ $label }}</label>
                    @endforeach
                </div>
                <div style="margin-left:auto;display:flex;gap:8px">
                    <button class="zx-btn blue">Show Report</button>
                    <button class="zx-btn orange" name="export" value="csv">Export CSV</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Summary SMS Reports <span class="sum-head">{{ number_format($messagesInRange) }} messages in range</span></div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            @foreach ([25, 50, 100] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($rows->isEmpty())
        <div class="zx-empty">No SMS records in this period.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    @foreach ($labels as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    <th class="num">SMS</th><th class="num">Delivered</th><th class="num">Failed</th>
                    <th class="num">Provider Rate</th><th class="num">Manager Payout</th>
                    <th class="num">Agent Payout</th><th class="num">Admin Payout</th>
                </tr>
                @foreach ($rows->forPage((int) request('page', 1), (int) request('per_page', 25)) as $row)
                    <tr>
                        @foreach ($groups as $g)
                            <td>{{ $row->{'g_' . $g} ?: '-' }}</td>
                        @endforeach
                        <td class="num" style="font-weight:700">{{ number_format($row->sms) }}</td>
                        <td class="num">{{ number_format($row->delivered) }}</td>
                        <td class="num">{{ number_format($row->failed) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) $row->provider_rate, 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) $row->manager_payout, 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) $row->agent_payout, 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) $row->admin_payout, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="tot-row">
                    <td colspan="{{ count($groups) }}">TOTAL</td>
                    <td class="num">{{ number_format($rows->sum('sms')) }}</td>
                    <td class="num">{{ number_format($rows->sum('delivered')) }}</td>
                    <td class="num">{{ number_format($rows->sum('failed')) }}</td>
                    <td class="num">$&nbsp;{{ number_format((float) $rows->sum('provider_rate'), 2) }}</td>
                    <td class="num">$&nbsp;{{ number_format((float) $rows->sum('manager_payout'), 2) }}</td>
                    <td class="num">$&nbsp;{{ number_format((float) $rows->sum('agent_payout'), 2) }}</td>
                    <td class="num">$&nbsp;{{ number_format((float) $rows->sum('admin_payout'), 2) }}</td>
                </tr>
            </table>
        </div>
        <div class="zx-empty">Showing {{ $rows->count() }} grouped {{ \Illuminate\Support\Str::plural('row', $rows->count()) }}</div>
    @endif
</div>
@endsection
