@extends('layouts.zenix')

@section('title', 'Log — ' . $connection->name)

@push('styles')
<style>
    .log-meta { display:grid; grid-template-columns:repeat(3, 1fr); gap:0; border:1px solid var(--line); border-top:0 }
    .log-meta div { padding:10px 14px; border-top:1px solid var(--line); border-right:1px solid var(--line) }
    .log-meta div:nth-child(3n) { border-right:0 }
    .log-meta .k { display:block; font-size:11px; text-transform:uppercase; color:var(--ink-3); letter-spacing:.4px }
    .log-meta .v { font-weight:700; color:var(--ink) }
    .log-filter { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:12px 14px; background:var(--surface-2); border-bottom:1px solid var(--line) }
    .log-filter label { display:block; font-size:11px; font-weight:700; color:var(--ink-2); text-transform:uppercase; margin-bottom:4px }
    .log-filter select, .log-filter input { padding:6px 8px; border:1px solid var(--line); border-radius:3px }
    .lvl { display:inline-block; min-width:46px; text-align:center; padding:1px 6px; border-radius:3px;
           font-size:11px; font-weight:700; text-transform:uppercase }
    .lvl.info { background:#e7f1fa; color:#2a7cc3 }
    .lvl.warn { background:#fdf0e0; color:#f0871f }
    .lvl.error { background:#fae7e7; color:#d9534f }
    .lvl.debug { background:var(--surface-2); color:var(--ink-2) }
    .ev { font-family:Consolas, monospace; font-weight:700; color:var(--brand) }
    .msg { font-family:Consolas, monospace; color:var(--ink) }
</style>
@endpush

@section('content')
<div class="panel">
    <div class="head">
        <span>{{ strtoupper($connection->name) }} &mdash; Connection Log</span>
        <a class="zx-btn gray" href="{{ $connection->kind === 'smpp_send' ? route('admin.smpp.send') : route('admin.smpp.index') }}">
            &larr; Back to SMPP {{ $connection->kind === 'smpp_send' ? 'Send' : 'Receive' }}</a>
    </div>
    <div class="log-meta">
        <div><span class="k">Direction / Mode</span><span class="v">{{ str_replace('/', ' / ', $connection->directionLabel()) }}</span></div>
        <div><span class="k">Host : Port</span><span class="v">{{ $connection->host ?: '0.0.0.0' }}:{{ $connection->port }}</span></div>
        <div><span class="k">System ID</span><span class="v">{{ $connection->system_id }}</span></div>
        <div><span class="k">State</span><span class="v">{{ $connection->enabled ? $connection->state : 'stopped' }}</span></div>
        <div><span class="k">MO / MT</span><span class="v">{{ number_format($connection->in_count) }} / {{ number_format($connection->out_count) }}</span></div>
        <div><span class="k">Owner</span><span class="v">{{ $connection->owner?->username ?? 'global' }}</span></div>
    </div>
</div>

<div class="panel">
    <div class="head">
        <span>Events</span>
        <span>
            <a class="zx-btn gray" href="{{ request()->fullUrl() }}"><x-icon name="refresh" size="16" /> Refresh</a>
            <form action="{{ route('admin.smpp.log.clear', $connection) }}" method="POST" style="display:inline"
                  onsubmit="return confirm('Clear every log line for this connection?')">
                @csrf @method('DELETE') <button class="zx-btn red">Clear log</button></form>
        </span>
    </div>

    <form method="GET" class="log-filter">
        <div><label>Level</label>
            <select name="level">
                <option value="">All</option>
                @foreach (\App\Models\ConnectionLog::LEVELS as $l)
                    <option value="{{ $l }}" @selected($level === $l)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div><label>Search</label>
            <input type="text" name="q" value="{{ $q }}" placeholder="event, message or IP"></div>
        <div><label>Show</label>
            <select name="show">
                @foreach ($shows as $s)
                    <option value="{{ $s }}" @selected($show === $s)>{{ $s }}</option>
                @endforeach
            </select></div>
        <div>
            <button class="zx-btn blue">Filter</button>
            <a class="zx-btn gray" href="{{ route('admin.smpp.log', $connection) }}">Reset</a>
        </div>
    </form>

    <table>
        <tr><th>Time</th><th>Level</th><th>Event</th><th>Message</th><th>Remote IP</th></tr>
        @forelse ($logs as $log)
            <tr>
                <td class="num">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                <td><span class="lvl {{ $log->level }}">{{ $log->level }}</span></td>
                <td class="ev">{{ $log->event }}</td>
                <td class="msg">{{ $log->message }}</td>
                <td>{{ $log->remote_ip ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="zx-empty">No events logged yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection
