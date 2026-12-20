@extends('layouts.zenix')

@section('title', 'Failed SMS Reports')

@push('styles')
    @include('admin.sms._tools_style')
@endpush

@section('content')
<p class="info-lead">Here you can view all the SMS records that were not delivered, with the reason they
were rejected.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <input type="text" name="number" value="{{ request('number') }}" placeholder="Search Number">
            <input type="text" name="cli" value="{{ request('cli') }}" placeholder="Search CLI">
            <button class="zx-btn blue"><x-icon name="search" size="16" style="vertical-align:-3px" /> Show Report</button>
            <button class="zx-btn orange" name="export" value="csv">Export CSV</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Failed SMS Reports</div>
    @include('admin.sms._tools', ['csv' => request()->fullUrlWithQuery(['export' => 'csv'])])
    @if ($rows->isEmpty())
        <div class="zx-empty">No failed SMS in this period.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr><th>Date</th><th>Number</th><th>CLI</th><th>SMS Message</th><th>Reason</th></tr>
                @foreach ($rows as $r)
                    <tr>
                        <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($r->received_at)->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $r->msisdn }}</td>
                        <td>{{ $r->cli ?: '-' }}</td>
                        <td class="msg-cell">{{ $r->message }}</td>
                        <td><span class="badge rejected">{{ str_replace('_', ' ', $r->reject_reason ?: $r->status) }}</span></td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }} entries</div>
    @endif
    {{ $rows->links() }}
</div>
@endsection
