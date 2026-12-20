@extends('layouts.zenix')

@section('title', 'SMS Details Stats')

@push('styles')
    @include('admin.sms._tools_style')
@endpush

@section('content')
<p class="info-lead">Every SMS detail record on the platform, showing which <strong>manager</strong> and which
<strong>agent</strong> the traffic came in under. Money is broken down as <strong>Provider Rate</strong>
(what the provider pays us) &rarr; <strong>Manager Payout</strong> &rarr; <strong>Agent Payout</strong> &rarr;
<strong>Admin</strong> (what is left for the house). Client payouts are an agent-side matter and are not shown here.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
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
            <select name="manager_id">
                <option value="">All Managers</option>
                @foreach ($managerOptions as $m)
                    <option value="{{ $m->id }}" @selected((int) request('manager_id') === $m->id)>{{ $m->username }}</option>
                @endforeach
            </select>
            <input type="text" name="number" value="{{ request('number') }}" placeholder="Search Number">
            <input type="text" name="cli" value="{{ request('cli') }}" placeholder="Search CLI">
            <select name="status">
                <option value="">Any Status</option>
                @foreach (['delivered', 'rejected', 'failed'] as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <select name="source">
                <option value="">Any Source</option>
                @foreach (['smpp' => 'SMPP', 'http' => 'HTTP', 'cr_api' => 'CR API'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('source') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
            <button class="zx-btn orange" name="export" value="csv">Export CSV</button>
            <a href="{{ route('admin.sms.details') }}" class="zx-btn gray">Reset</a>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">SMS Details Stats</div>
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
                    <th>Date</th><th>Range</th><th>Number</th><th>CLI</th><th>Message</th><th>Provider</th>
                    <th>Manager</th><th>Agent</th><th>Src</th><th>Status</th>
                    <th class="num">Provider Rate</th><th class="num">Manager Payout</th>
                    <th class="num">Agent Payout</th><th class="num">Admin</th>
                </tr>
                @foreach ($rows as $r)
                    <tr>
                        <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($r->received_at)->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $r->range_name ?: '-' }}</td>
                        <td>{{ $r->msisdn }}</td>
                        <td>{{ $r->cli ?: '-' }}</td>
                        <td class="msg-cell">{{ $r->message }}</td>
                        <td style="font-weight:600">{{ $r->provider ?: '-' }}</td>
                        <td>{{ $r->manager_name ?: '-' }}</td>
                        <td>{{ $r->agent_name ?: '-' }}</td>
                        <td>{{ strtoupper($r->source) }}</td>
                        <td><span class="badge {{ $r->status }}">{{ strtoupper($r->status) }}</span></td>
                        <td class="num">$ {{ number_format((float) $r->provider_rate, 3) }}</td>
                        <td class="num">$ {{ number_format((float) $r->manager_payout, 3) }}</td>
                        <td class="num">$ {{ number_format((float) $r->agent_payout, 3) }}</td>
                        <td class="num">$ {{ number_format((float) $r->admin_payout, 3) }}</td>
                    </tr>
                @endforeach
                <tr class="tot-row">
                    <td>Total SMS<br>{{ number_format($totalSms) }}</td>
                    <td colspan="9"></td>
                    <td colspan="4" style="padding:0">
                        <table style="margin:0;width:100%">
                            <tr><td>Currency</td><td class="num">Provider Rate</td><td class="num">Manager Payout</td>
                                <td class="num">Agent Payout</td><td class="num">Admin</td></tr>
                            @foreach (['USD' => '$', 'EUR' => '&euro;', 'GBP' => '&pound;'] as $cur => $sym)
                                @php($t = $totals[$cur] ?? null)
                                <tr>
                                    <td>{{ $cur }}</td>
                                    <td class="num">{!! $sym !!} {{ number_format((float) ($t->provider_rate ?? 0), 2) }}</td>
                                    <td class="num">{!! $sym !!} {{ number_format((float) ($t->manager_payout ?? 0), 2) }}</td>
                                    <td class="num">{!! $sym !!} {{ number_format((float) ($t->agent_payout ?? 0), 2) }}</td>
                                    <td class="num">{!! $sym !!} {{ number_format((float) ($t->admin_payout ?? 0), 2) }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </div>
        <div class="zx-empty">Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }} entries</div>
    @endif
    {{ $rows->links() }}
</div>
@endsection
