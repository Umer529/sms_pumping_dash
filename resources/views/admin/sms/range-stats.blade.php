@extends('layouts.zenix')

@section('title', 'Range SMS Stats')

@push('styles')
    @include('admin.sms._tools_style')
@endpush

@section('content')
<p class="info-lead">SMS traffic and payout per number range for the selected period.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <select name="range_id" style="min-width:300px">
                <option value="">All Ranges</option>
                @foreach ($rangeOptions as $r)
                    <option value="{{ $r->id }}" @selected($rangeId === $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
            <button class="zx-btn orange" name="export" value="csv">Export CSV</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Range SMS Stats</div>
    @include('admin.sms._tools', ['csv' => request()->fullUrlWithQuery(['export' => 'csv'])])
    @if ($ranges->isEmpty())
        <div class="zx-empty">No ranges yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Range</th><th>Country</th><th>Operator</th><th class="num">Numbers</th>
                    <th class="num">SMS</th><th class="num">Delivered</th><th class="num">Failed</th>
                    <th class="num">Numbers Used</th><th class="num">Agents</th>
                    <th class="num">Agent Payout</th><th class="num">Admin Payout</th>
                </tr>
                @foreach ($ranges as $r)
                    @php($s = $stats[$r->id] ?? null)
                    <tr>
                        <td><a class="name-link" href="{{ route('admin.sms.details', ['range_id' => $r->id, 'from' => $from, 'to' => $to]) }}">{{ $r->name }}</a></td>
                        <td>{{ $r->country_name }}</td>
                        <td>{{ $r->operator ?: '-' }}</td>
                        <td class="num">{{ number_format($r->numbers_count) }}</td>
                        <td class="num" style="font-weight:700">{{ number_format((int) ($s->sms ?? 0)) }}</td>
                        <td class="num">{{ number_format((int) ($s->delivered ?? 0)) }}</td>
                        <td class="num">{{ (int) ($s->failed ?? 0) }}</td>
                        <td class="num">{{ (int) ($s->numbers_used ?? 0) }}</td>
                        <td class="num">{{ (int) ($s->agents ?? 0) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->agent_payout ?? 0), 2) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) ($s->admin_payout ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $ranges->count() }} of {{ $total }} entries</div>
    @endif
</div>
@endsection
