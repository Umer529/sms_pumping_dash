@extends('layouts.zenix')

@section('title', 'SMS Test Panel')

@push('styles')
    @include('panel._styles')
@endpush

@section('content')
<p class="info-lead">Send a test to any number on the left, then watch it land on the right. Times are UTC.</p>

<div class="pn-two">
    <div class="panel">
        <div class="head">Test numbers</div>
        <div class="pn-tools">
            <form method="GET">
                <label for="q">Search:</label>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="range name, prefix or number">
                <button class="zx-btn blue">Filter</button>
            </form>
        </div>
        @include('partials.export-btns', ['name' => 'test-numbers'])
        <table>
            <tr><th>Range</th><th>Prefix</th><th>Test number</th></tr>
            @forelse ($tests as $t)
                <tr>
                    <td style="font-weight:600">{{ $t->range_name }}</td>
                    <td class="pn-mono">{{ $t->prefix }}</td>
                    <td class="pn-mono" style="font-weight:600">{{ $t->msisdn }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="zx-empty" style="text-align:center">No test numbers{{ $q !== '' ? ' match this search' : ' yet' }}.</td></tr>
            @endforelse
        </table>
        <div class="pn-foot">
            <span>Showing {{ $tests->firstItem() ?? 0 }} to {{ $tests->lastItem() ?? 0 }} of {{ $tests->total() }} entries</span>
            <span>{{ $tests->links() }}</span>
        </div>
    </div>

    <div class="panel">
        <div class="head">
            <span>Recent inbound &middot; 24h</span>
            <a href="{{ request()->fullUrl() }}" class="zx-btn blue" title="Refresh" style="padding:6px 10px"><x-icon name="history" size="16" style="vertical-align:-3px" /></a>
        </div>
        @include('partials.export-btns', ['name' => 'recent-inbound'])
        <table>
            <tr><th>Date</th><th>Range</th><th>Number</th><th>CLI</th><th>Message</th></tr>
            @forelse ($inbound as $m)
                <tr>
                    <td class="pn-mono" style="white-space:nowrap">{{ $m->received_at->utc()->format('m-d H:i:s') }}</td>
                    <td>{{ $m->range_name ?: '-' }}</td>
                    <td class="pn-mono">{{ $m->msisdn }}</td>
                    <td>{{ $m->cli ?: '-' }}</td>
                    <td style="font-size:12px;max-width:260px;word-break:break-word">{{ $m->message }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="zx-empty" style="text-align:center">Nothing has reached a test number in the last 24 hours.</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
