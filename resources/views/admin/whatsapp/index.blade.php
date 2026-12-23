@extends('layouts.zenix')

@section('title', 'WhatsApp Bot')

@push('styles')
    <style>
        .wa-tabs { float: right; display: flex; gap: 4px; align-items: center; }
        .wa-tabs a { padding: 6px 14px; border-radius: 3px 3px 0 0; text-decoration: none;
            background: var(--surface-2); color: var(--ink); font-weight: 600; font-size: 12px; }
        .wa-tabs a.on { background: var(--brand-fill); color: #fff; }
        .wa-state { background: #fdecec; color: #b42318; font-weight: 600; padding: 4px 12px; border-radius: 3px;
            font-weight: 700; font-size: 11px; }
        .wa-state.on { background: #e7f6ec; color: #15803d; }
        .wa-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .wa-grid { grid-template-columns: 1fr; } }
        .kv td:first-child { font-weight: 600; width: 35%; }
        .pair-box { border: 2px dashed var(--line); border-radius: 6px; padding: 28px; text-align: center; color: var(--ink-3); }
        .pair-box .label { letter-spacing: 2px; font-weight: 600; margin-bottom: 14px; }
        .pair-box .code { font-size: 28px; letter-spacing: 10px; font-family: Consolas, monospace; color: var(--brand); font-weight: 700; }
        .pair-box .dots { font-size: 22px; letter-spacing: 14px; }
        .wa-hint { color: var(--ink-3); font-size: 12px; margin-top: 8px; }
        .wa-chip { background: var(--surface-2); color: var(--ink-2); font-family: Consolas, monospace;
            font-size: 11px; padding: 2px 8px; border-radius: 3px; }
        .role-chip { background: var(--brand-soft); color: var(--brand); font-weight: 600; font-size: 11px; padding: 2px 8px; border-radius: 3px; }
    </style>
@endpush

@section('content')
@php
    $st = $state['status'] ?? null;
    $code = $st === 'pairing' ? ($state['code'] ?? null) : null;
@endphp
<div class="panel">
    <div class="head">WhatsApp Bot &mdash; Connection
        <span class="wa-tabs">
            <a href="{{ route('admin.whatsapp.index') }}" class="on">Connection</a>
            <a href="{{ route('admin.whatsapp.control') }}">Bot Control</a>
            <span class="wa-state {{ $st === 'open' ? 'on' : '' }}">{{ $st === 'open' ? 'Connected' : 'Disconnected' }}</span>
        </span>
    </div>
    <div class="body wa-grid">
        <div>
            <table class="kv">
                <tr><td>Bot number</td><td>{{ ! empty($state['me']) ? '+' . $state['me'] : '— not connected —' }}</td></tr>
                <tr><td>Daemon</td><td>{{ $state ? 'running (seen ' . \Illuminate\Support\Carbon::parse($state['seen_at'])->diffForHumans() . ')' : 'unreachable' }}</td></tr>
                <tr><td>Connection</td><td>{{ $st ? str_replace('_', ' ', $st) : 'unreachable' }}</td></tr>
                <tr><td>Started</td><td>{{ ! empty($state['started_at']) ? \Illuminate\Support\Carbon::parse($state['started_at'])->format('Y-m-d H:i:s') : '—' }}</td></tr>
                <tr><td>Last error</td><td style="color:#d9534f">{{ $state ? ($state['error'] ?? '—') : 'no heartbeat from the sms_wa container' }}</td></tr>
            </table>
            <form method="POST" action="{{ route('admin.whatsapp.pair') }}" class="zx-form" style="margin-top:14px">
                @csrf
                <label class="f">Bot phone number (country code, digits only)</label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
                    <input type="text" name="phone" value="{{ old('phone', $botPhone) }}" placeholder="e.g. 923001234567"
                           style="flex:1;min-width:200px" required>
                    <button class="zx-btn blue">Generate Pairing Code</button>
                    <button class="zx-btn red" form="wa-reset">Logout / Reset Session</button>
                </div>
            </form>
            <form id="wa-reset" method="POST" action="{{ route('admin.whatsapp.reset') }}"
                  onsubmit="return confirm('Reset the bot session?')">@csrf</form>
            <div class="wa-hint">Open WhatsApp on that phone &rarr; Linked Devices &rarr; <em>Link with phone
                number</em>, then enter the 8-digit code below. No QR scan needed.</div>
        </div>
        <div class="pair-box">
            <div class="label">PAIRING CODE</div>
            @if ($code)
                <div class="code">{{ $code }}</div>
                <div class="wa-hint">Codes expire after about a minute &mdash; generate a new one if it is refused.</div>
            @elseif ($pending)
                <div class="dots">&bull; &bull; &bull; &bull; &bull; &bull; &bull; &bull;</div>
                <div class="wa-hint">Waiting for the bot daemon&hellip;</div>
            @elseif ($st === 'open')
                <div class="wa-hint" style="color:#15803d;font-weight:600">Linked. Use Logout / Reset to pair another number.</div>
            @else
                <div class="dots">&bull; &bull; &bull; &bull; &bull; &bull; &bull; &bull;</div>
                <div class="wa-hint">Enter a number and click Generate.</div>
            @endif
        </div>
    </div>
</div>

<div class="panel">
    <div class="head">WhatsApp-Linked Accounts</div>
    @if ($linked->isEmpty())
        <div class="zx-empty">No accounts have a phone number linked yet.</div>
    @else
        <table>
            <tr><th>#</th><th>Username</th><th>Role</th><th>Name</th><th>Phone</th><th>Status</th><th>Created</th></tr>
            @foreach ($linked as $u)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td style="font-weight:600">{{ $u->username }}</td>
                    <td><span class="role-chip">{{ $u->role }}</span></td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->phone }}</td>
                    <td>{{ ucfirst($u->status) }}</td>
                    <td>{{ $u->created_at?->format('Y-m-d H:i:s') }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</div>

<div class="panel">
    <div class="head">Accounts Auto-Created by the Bot</div>
    @if ($autoCreated->isEmpty())
        <div class="zx-empty">The bot has not created any accounts yet.</div>
    @else
        <table>
            <tr><th>#</th><th>Username</th><th>Name</th><th>Phone</th><th>Status</th><th>Created</th></tr>
            @foreach ($autoCreated as $u)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><span class="wa-chip">{{ $u->username }}</span></td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->phone }}</td>
                    <td>{{ ucfirst($u->status) }}</td>
                    <td>{{ $u->created_at?->format('Y-m-d H:i:s') }}</td>
                </tr>
            @endforeach
        </table>
    @endif
    <div class="zx-empty" style="font-size:12px">Agent accounts carry balance and allocation rights &mdash;
        review bot-created accounts and disable self-signup on the Bot Control page once onboarding is done.</div>
</div>
@if ($pending || $st === 'pairing' || $st === 'connecting')
    <script>setTimeout(() => location.reload(), 4000);</script>
@endif
@endsection
