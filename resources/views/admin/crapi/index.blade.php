@extends('layouts.zenix')

@section('title', 'CR API Connection')

@section('content')
<p class="info-lead"><strong>CR API Connection</strong> &mdash; connect your other panels (IMS, Lamix, etc.). Paste
that panel's API <strong>URL</strong> and <strong>token</strong>, and this panel polls it every second and pulls every new SMS
straight into your SMS logs &mdash; exactly like SMPP and HTTP traffic, priced and billed the same way.</p>

<div class="panel">
    <div class="head">CR API Connections</div>
    <table>
        <tr><th>Name</th><th>API URL</th><th>Auth</th><th>Poll</th><th>State</th><th>In SMS logs</th><th>Action</th></tr>
        @forelse ($connections as $c)
            <tr>
                <td class="num">{{ $c->name }}</td>
                <td>{{ $c->url }}</td>
                <td>{{ $c->headers['auth_type'] ?? '-' }}</td>
                <td>{{ $c->poll_seconds }}s</td>
                <td>
                    <span class="badge {{ $c->enabled ? 'enabled' : 'stopped' }}">{{ $c->enabled ? 'polling' : 'stopped' }}</span>
                    @if ($c->last_hit_at)
                        <small style="display:block;color:var(--ink-3)">last {{ $c->last_hit_at->diffForHumans() }}</small>
                    @endif
                    @if ($c->last_error)
                        <a href="#" class="err-toggle" onclick="this.nextElementSibling.toggleAttribute('hidden'); return false;">Show error details</a>
                        <div class="err-detail" hidden>{{ $c->last_error }}</div>
                    @endif
                </td>
                <td>{{ number_format($c->in_count) }}</td>
                <td>
                    <a class="zx-btn gray" href="{{ route('admin.smpp.log', $c) }}">View log</a>
                    <form action="{{ route('admin.crapi.destroy', $c) }}" method="POST" style="display:inline"
                          onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE') <button class="zx-btn red" title="Delete" aria-label="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="zx-empty">No connections yet. Add one below.</td></tr>
        @endforelse
    </table>
</div>

<div class="panel">
    <div class="head">Add / Edit Connection</div>
    <div class="body">
        <form action="{{ route('admin.crapi.store') }}" method="POST" class="zx-form">
            @csrf
            <div class="row2"><label>Connection Name</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. IMS Agent, Lamix Agent" required></div>
            <div class="row2"><label>API URL</label>
                <input type="text" name="url" value="{{ old('url') }}" placeholder="https://upstream-panel.com/api/get-sms" required></div>
            <div class="row2"><label>Auth Type</label>
                <select name="auth_type">
                    @foreach (['bearer' => 'Bearer Token', 'api_key' => 'API Key Header', 'basic' => 'Basic Auth', 'url_token' => 'Token in URL (?token=)', 'none' => 'No Auth'] as $v => $label)
                        <option value="{{ $v }}" @selected(old('auth_type') === $v)>{{ $label }}</option>
                    @endforeach
                </select></div>
            <div class="row2"><label>API Token</label>
                <input type="text" name="token" value="{{ old('token') }}" placeholder="paste the token from that panel"></div>
            <div class="row2"><label>Header / Param Name</label>
                <span><input type="text" name="header_name" value="{{ old('header_name') }}" placeholder="X-API-Key">
                <small class="hint">Optional. Header name (API Key) or query param (Token in URL).</small></span></div>
            <div class="row2"><label>Method / Poll</label>
                <span style="display:flex; gap:8px; align-items:center">
                    <select name="method" style="width:110px"><option>GET</option><option>POST</option></select>
                    fetch every <input type="number" name="poll_seconds" value="{{ old('poll_seconds', 1) }}" style="width:90px" min="1"> seconds
                </span></div>
            <div class="row2"><label>Enabled</label>
                <span><input type="checkbox" name="enabled" value="1" checked> Start polling immediately after saving.</span></div>
            <div class="row2"><label>Extra Headers</label>
                <span><textarea name="extra_headers" rows="2" placeholder='{"X-Account": "zenix"}'>{{ old('extra_headers') }}</textarea>
                <small class="hint">Optional JSON object.</small></span></div>
            <div class="row2"><label>Field Map (advanced)</label>
                <span><textarea name="field_map" rows="2" placeholder='{"msisdn": "to", "message": "text"}'>{{ old('field_map') }}</textarea>
                <small class="hint">Only needed if auto-detection guesses wrong. Leave blank and use Test first &mdash;
                    most APIs are detected automatically.</small></span></div>
            <button class="zx-btn blue">Save Connection</button>
            <button type="reset" class="zx-btn gray">Clear</button>
        </form>
    </div>
</div>
@endsection
