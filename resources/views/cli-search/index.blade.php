@extends('layouts.zenix')

@section('title', 'CLI Search')

@push('styles')
<style>
    .cli-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 16px; align-items: end; }
    .cli-form .fld label { display: block; font-size: 11px; letter-spacing: .1em; text-transform: uppercase;
        color: var(--ink-3); font-weight: 600; margin-bottom: 8px; }
    .cli-form .fld input { width: 100%; }
    @media (max-width: 820px) { .cli-form { grid-template-columns: 1fr; } }
    .cli-cap { padding: 0 20px 14px; color: var(--ink-3); font-size: 13px; }
    .cli-page { display: flex; justify-content: space-between; align-items: center;
        padding: 14px 20px; color: var(--ink-3); font-size: 13px; }
</style>
@endpush

@section('content')
<p class="info-lead">See which ranges a sender has been running on in the last 24 hours.
Type the sender in full, exactly as it appears. Capital letters do not matter.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form cli-form">
            <div class="fld">
                <label for="cli">Sender (CLI)</label>
                <input type="text" id="cli" name="cli" value="{{ $cli }}" placeholder="The full sender, e.g. facebook">
            </div>
            <div class="fld">
                <label for="message">Message text</label>
                <input type="text" id="message" name="message" value="{{ request('message') }}"
                       placeholder="Any words from the message">
            </div>
            <div><button class="zx-btn blue">Search</button></div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">
        <span>Ranges running this CLI</span>
        <span style="text-transform:none;letter-spacing:0;font-weight:500">
            Show
            <select class="zx-sel" style="width:auto;display:inline-block"
                    onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
                @foreach ([25, 50, 100] as $pp)
                    <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }}</option>
                @endforeach
            </select>
            per page
        </span>
    </div>
    @if ($capped)
        <div class="cli-cap">Showing the {{ $rows->total() }} most recently seen ranges.</div>
    @endif
    <table>
        <tr><th>Range</th><th>Last seen</th><th class="num">Hits</th></tr>
        @forelse ($rows as $r)
            <tr>
                <td style="font-weight:600">{{ $r->range_name }}</td>
                <td style="font-family:var(--mono)">{{ \Illuminate\Support\Carbon::parse($r->last_seen)->utc()->format('Y-m-d H:i:s') }} UTC</td>
                <td class="num">{{ number_format($r->hits) }}</td>
            </tr>
        @empty
            <tr><td colspan="3" style="text-align:center;color:var(--ink-3);padding:40px">
                {{ $searched ? 'No data available in table.' : 'Type a sender above to see where it is running.' }}
            </td></tr>
        @endforelse
    </table>
    <div class="cli-page">
        <span>Showing {{ $rows->firstItem() ?? 0 }} to {{ $rows->lastItem() ?? 0 }} of {{ $rows->total() }} entries</span>
        <span>{{ $rows->links() }}</span>
    </div>
</div>
@endsection
