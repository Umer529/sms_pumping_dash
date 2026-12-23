@extends('layouts.zenix')

@section('title', 'Bot Control')

@push('styles')
    <style>
        .wa-tabs { float: right; display: flex; gap: 4px; }
        .wa-tabs a { padding: 6px 14px; border-radius: 3px 3px 0 0; text-decoration: none;
            background: var(--surface-2); color: var(--ink); font-weight: 600; font-size: 12px; }
        .wa-tabs a.on { background: var(--brand-fill); color: #fff; }
        .ctl-row { display: grid; grid-template-columns: 340px 1fr; gap: 20px; align-items: start;
            padding: 14px 0; }
        @media (max-width: 1100px) { .ctl-row { grid-template-columns: 1fr; } }
        .ctl-row label { font-weight: 700; }
        .ctl-row input { width: 150px; }
        .ctl-hint { color: var(--ink-2); font-size: 12px; margin-top: 6px; max-width: 900px; }
        .kv2 td:first-child { font-weight: 600; }
        .set-chip { background: var(--surface-2); color: var(--ink-2); font-family: Consolas, monospace;
            font-size: 11px; padding: 2px 6px; border-radius: 3px; }
    </style>
@endpush

@section('content')
<div class="panel">
    <div class="head">Bot Control &mdash; Settings
        <span class="wa-tabs">
            <a href="{{ route('admin.whatsapp.index') }}">Connection</a>
            <a href="{{ route('admin.whatsapp.control') }}" class="on">Bot Control</a>
        </span>
    </div>
    <div class="body">
        <form method="POST" action="{{ route('admin.whatsapp.saveControl') }}" class="zx-form">
            @csrf @method('PUT')
            <div class="ctl-row">
                <label>Max Allocation Limit Per Range / Request</label>
                <div>
                    <input type="number" name="wa_max_alloc_per_request" value="{{ old('wa_max_alloc_per_request', $maxPerRequest) }}" min="1" max="1000">
                    <div class="ctl-hint">Hard ceiling on how many numbers one request may take out of a range,
                        no matter how many are free. Allowed: 1&ndash;1000.</div>
                </div>
            </div>
            <div class="ctl-row">
                <label>Daily Max Numbers Limit Per Agent Across All Ranges (All Countries)</label>
                <div>
                    <input type="number" name="daily_max_per_agent" value="{{ old('daily_max_per_agent', $dailyPerAgent) }}" min="1" max="100000">
                    <div class="ctl-hint">Total numbers one agent may receive in a day, counted across every range
                        and country combined. A request that would push the agent past it is refused with
                        &ldquo;Daily total limit reached. You cannot exceed your daily allocation limit across all
                        ranges.&rdquo; The per-agent total resets at 00:00. Allowed: 1&ndash;100000.</div>
                </div>
            </div>
            <div class="ctl-row">
                <label>Daily Max New Account Signups Limit</label>
                <div>
                    <input type="number" name="wa_daily_max_signups" value="{{ old('wa_daily_max_signups', $maxSignups) }}" min="0" max="10000">
                    <div class="ctl-hint">Total accounts the bot may create per day across all users. When it is
                        reached, new registrations get &ldquo;Today's registration limit has been reached. Please
                        try again tomorrow.&rdquo; Allowed: 0&ndash;10000.</div>
                </div>
            </div>
            <div class="ctl-row">
                <label>Self-Signup: Manager For New Agents</label>
                <div>
                    <select name="wa_signup_manager_id" style="width:220px">
                        <option value="">&mdash; signup closed &mdash;</option>
                        @foreach ($managers as $id => $username)
                            <option value="{{ $id }}" @selected((string) old('wa_signup_manager_id', $signupManager) === (string) $id)>{{ $username }}</option>
                        @endforeach
                    </select>
                    <div class="ctl-hint">Someone whose phone is not linked to an account can send
                        &ldquo;REGISTER Their Name&rdquo;. The bot creates a <strong>disabled</strong> agent under this
                        manager; it can log in and use the bot only after an admin enables it.</div>
                </div>
            </div>
            <div style="margin-top:8px">
                <button class="zx-btn blue">Save / Update Settings</button>
                <a href="{{ route('admin.whatsapp.index') }}" class="zx-btn gray">Back to Connection</a>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Current Values &mdash; Both Allocation Limits Side by Side</div>
    <table class="kv2">
        <tr><th></th><th>Max Allocation Limit Per Range / Request</th><th>Daily Max Numbers Limit Per Agent (All Countries)</th></tr>
        <tr><td>Current value</td><td style="font-weight:700">{{ $maxPerRequest }}</td><td style="font-weight:700">{{ $dailyPerAgent }}</td></tr>
        <tr><td>Applies to</td><td>One request, one range</td><td>One agent, all ranges combined, per calendar day</td></tr>
        <tr><td>Resets</td><td>Every request</td><td>Automatically at 00:00</td></tr>
        <tr>
            <td>Last updated by</td>
            <td>{{ $updaterNames[$meta['wa_max_alloc_per_request']->updated_by ?? 0] ?? '—' }}</td>
            <td>{{ $updaterNames[$meta['daily_max_per_agent']->updated_by ?? 0] ?? '—' }}</td>
        </tr>
        <tr>
            <td>Last updated</td>
            <td>{{ isset($meta['wa_max_alloc_per_request']) && $meta['wa_max_alloc_per_request']->updated_at ? \Illuminate\Support\Carbon::parse($meta['wa_max_alloc_per_request']->updated_at)->format('Y-m-d H:i:s') : '—' }}</td>
            <td>{{ isset($meta['daily_max_per_agent']) && $meta['daily_max_per_agent']->updated_at ? \Illuminate\Support\Carbon::parse($meta['daily_max_per_agent']->updated_at)->format('Y-m-d H:i:s') : '—' }}</td>
        </tr>
    </table>
</div>

<div class="panel">
    <div class="head">Numbers Allocated Today, Per Agent</div>
    @if ($todayPerAgent->isEmpty())
        <div class="zx-empty">No numbers allocated today yet.</div>
    @else
        <table>
            <tr><th>Agent</th><th class="num">Numbers today</th><th class="num">Daily limit</th><th class="num">Left</th></tr>
            @foreach ($todayPerAgent as $agentId => $today)
                <tr>
                    <td style="font-weight:600">{{ $agentNames[$agentId] ?? "#$agentId" }}</td>
                    <td class="num">{{ $today }}</td>
                    <td class="num">{{ $dailyPerAgent }}</td>
                    <td class="num">{{ max(0, $dailyPerAgent - $today) }}</td>
                </tr>
            @endforeach
        </table>
    @endif
    <div class="zx-empty" style="font-size:12px">Counted from the allocation history with
        <span class="set-chip">allocated_at &gt;= today</span> &mdash; the same count checked before every
        allocation, so it includes allocations made from the web panel.</div>
</div>

<div class="panel">
    <div class="head">Current Values</div>
    <table>
        <tr><th>Setting</th><th class="num">Value</th><th>Notes</th></tr>
        <tr><td>Max Allocation Limit Per Range / Request</td><td class="num">{{ $maxPerRequest }}</td><td></td></tr>
        <tr><td>Daily Max Numbers Limit Per Agent Across All Ranges (All Countries)</td><td class="num">{{ $dailyPerAgent }}</td><td></td></tr>
        <tr><td>Daily Max New Account Signups Limit</td><td class="num">{{ $maxSignups }}</td><td></td></tr>
        <tr><td>Accounts created today (counter)</td><td class="num" style="font-weight:700">{{ $signupsToday }} / {{ $maxSignups }}</td>
            <td style="color:var(--ink-2)">Resets automatically at 00:00 &mdash; it is counted from today's signup records,
                so there is nothing to clear manually.</td></tr>
    </table>
    <div class="zx-empty" style="font-size:12px">Values are stored in the <span class="set-chip">settings</span>
        table and read on every request. Saving here takes effect immediately.</div>
</div>
@endsection
