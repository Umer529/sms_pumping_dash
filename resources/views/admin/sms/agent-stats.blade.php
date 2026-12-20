@extends('layouts.zenix')

@section('title', 'Agent SMS Stats')

@push('styles')
    @include('admin.sms._tools_style')
@endpush

@section('content')
<p class="info-lead">SMS traffic and payout per agent account for the selected period, with the
<strong>manager</strong> each agent sits under.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <select name="agent_id">
                <option value="">All Agents</option>
                @foreach ($agentOptions as $a)
                    <option value="{{ $a->id }}" @selected($agentId === $a->id)>{{ $a->username }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
            <button class="zx-btn orange" name="export" value="csv">Export CSV</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Agent SMS Stats</div>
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
        <div class="zx-empty">No agent accounts yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Agent</th><th>Manager</th><th>Company</th><th class="num">Numbers</th>
                    <th class="num">SMS</th><th class="num">Delivered</th><th class="num">Failed</th>
                    <th class="num">Numbers Used</th><th class="num">Ranges</th>
                    <th class="num">Provider Rate</th><th class="num">Manager Payout</th>
                    <th class="num">Agent Payout</th><th class="num">Admin Payout</th>
                </tr>
                @foreach ($agents as $a)
                    @php($s = $stats[$a->id] ?? null)
                    <tr>
                        <td><a class="name-link" href="{{ route('admin.sms.details', ['agent_id' => $a->id, 'from' => $from, 'to' => $to]) }}">{{ $a->username }}</a></td>
                        <td>{{ $a->parent?->role === 'manager' ? $a->parent->username : '-' }}</td>
                        <td>{{ $a->company ?: '-' }}</td>
                        <td class="num">{{ number_format($a->numbers_count) }}</td>
                        <td class="num" style="font-weight:700">{{ number_format((int) ($s->sms ?? 0)) }}</td>
                        <td class="num">{{ number_format((int) ($s->delivered ?? 0)) }}</td>
                        <td class="num">{{ (int) ($s->failed ?? 0) }}</td>
                        <td class="num">{{ (int) ($s->numbers_used ?? 0) }}</td>
                        <td class="num">{{ (int) ($s->ranges ?? 0) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->provider_rate ?? 0), 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->manager_payout ?? 0), 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->agent_payout ?? 0), 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->admin_payout ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $agents->count() }} of {{ $total }} entries</div>
    @endif
</div>
@endsection
