@extends('layouts.zenix')

@section('title', 'My SMS')

@push('styles')
    @include('admin.sms._tools_style')
@endpush

@section('content')
<p class="info-lead">Every SMS that landed on the numbers you hold.
@if ($payoutColumn)
    The <strong>Payout</strong> column is your share of each message; it is already counted in your balance.
@else
    Payouts are settled by the agent who allocated your numbers and are not shown here.
@endif
</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <input type="text" name="number" value="{{ request('number') }}" placeholder="Search Number">
            <input type="text" name="cli" value="{{ request('cli') }}" placeholder="Search CLI">
            <select name="status">
                <option value="">Any Status</option>
                @foreach (['delivered', 'rejected', 'failed'] as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
            <a href="{{ route('my-sms.index') }}" class="zx-btn gray">Reset</a>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">My SMS</div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            {{-- shortcut: "All" stops at 10,000 rows; raise it or stream a server export if lists outgrow that. --}}
            @foreach ([25, 50, 100, 500, 1000, 10000] as $pp)
                <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp === 10000 ? 'All (max 10,000)' : $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($rows->isEmpty())
        <div class="zx-empty">No SMS on your numbers in this period.</div>
    @else
        @include('partials.export-btns', ['name' => 'sms'])
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Date</th><th>Range</th><th>Number</th><th>CLI</th><th>Message</th>
                    <th>Src</th><th>Status</th>
                    @if ($payoutColumn)<th class="num">Payout</th>@endif
                </tr>
                @foreach ($rows as $r)
                    <tr>
                        <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($r->received_at)->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $r->range_name ?: '-' }}</td>
                        <td>{{ $r->msisdn }}</td>
                        <td>{{ $r->cli ?: '-' }}</td>
                        <td class="msg-cell">{{ $r->message }}</td>
                        <td>{{ strtoupper($r->source) }}</td>
                        <td><span class="badge {{ $r->status }}">{{ strtoupper($r->status) }}</span></td>
                        @if ($payoutColumn)
                            <td class="num">$&nbsp;{{ number_format((float) $r->own_payout, 3) }}</td>
                        @endif
                    </tr>
                @endforeach
                <tr class="tot-row">
                    <td>Total SMS<br>{{ number_format($totalSms) }}</td>
                    <td colspan="6"></td>
                    @if ($payoutColumn)
                        <td class="num">Your Payout<br>$&nbsp;{{ number_format($ownPayout, 2) }}</td>
                    @endif
                </tr>
            </table>
        </div>
        <div class="zx-empty">Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }} entries</div>
    @endif
    {{ $rows->links() }}
</div>
@endsection
