@extends('layouts.zenix')

@section('title', 'HTTP Receive')

@section('content')
<div class="panel">
    <div class="head">How Receiving Works</div>
    <div class="body">
        <p style="margin-top:0"><strong>Taking HTTP from a provider.</strong> Two things are exchanged and nothing else &mdash; no token,
            no key, no password.</p>
        <ol style="color:var(--ink-2)">
            <li>They give you <strong>their server IP</strong>. You add it below.</li>
            <li>You give them <strong>this URL</strong>: <span class="code-chip">{{ url('/api/apis') }}</span></li>
        </ol>
        <p class="hint" style="color:var(--ink-3); margin-bottom:0">We recognise the provider by the address the SMS arrives
            from, so any request from a whitelisted IP is accepted. Anything else is refused and logged.</p>
    </div>
</div>

<div class="panel">
    <div class="head">
        <span>Receive Connections</span>
        <button type="button" class="zx-btn blue" onclick="document.getElementById('addConn').showModal()">+ Add Connection</button>
    </div>
    <table>
        <tr><th>Name</th><th>Their IP(s)</th><th>Aliases</th><th class="num">OK</th><th class="num">Failed</th><th>Last hit</th><th>Status</th><th>Action</th></tr>
        @forelse ($connections as $conn)
            <tr>
                <td style="font-weight:600">{{ $conn->name }}</td>
                <td><span class="code-chip">{{ implode(', ', $conn->getIps()) }}</span></td>
                <td>{{ implode(', ', array_keys($conn->field_map ?? [])) ?: '-' }}</td>
                <td class="num">{{ number_format($conn->in_count) }}</td>
                <td class="num">{{ number_format($conn->fail_count) }}</td>
                <td style="white-space:nowrap">{{ $conn->last_hit_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td><span class="badge {{ $conn->enabled ? 'enabled' : 'disabled' }}">{{ $conn->enabled ? 'ENABLED' : 'DISABLED' }}</span></td>
                <td>
                    <form action="{{ route('admin.http-receive.destroy', $conn) }}" method="POST" style="display:inline"
                          onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE') <button class="zx-btn red" title="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="zx-empty">No connections configured.</td></tr>
        @endforelse
    </table>
</div>

<div class="panel">
    <div class="head">What To Send Us</div>
    <div class="body">
        <div class="code-dark">GET {{ url('/api/apis') }}?number=93701306190&cli=Facebook&message=746251+is+your+code

200  {"status":"OK","id":1234}
202  {"status":"REJECTED","reason":"no range covers this number"}
403  {"status":"error","error":"ip 1.2.3.4 is not whitelisted"}</div>
        <p class="hint" style="color:var(--ink-3); margin-bottom:0">POST with a JSON or form body works the same way. Common
            aliases are accepted automatically: <span class="code-chip">to</span> <span class="code-chip">msisdn</span>
            <span class="code-chip">destination</span> for the number, <span class="code-chip">from</span>
            <span class="code-chip">sender</span> <span class="code-chip">source</span> for the CLI, and
            <span class="code-chip">text</span> <span class="code-chip">msg</span> <span class="code-chip">content</span>
            <span class="code-chip">body</span> for the message.</p>
    </div>
</div>

@php
    $fieldMapExample = json_encode(['zong' => ['range_id' => 1, 'provider' => 'Zong']]);
@endphp
<dialog class="zx-modal" id="addConn" style="width:640px">
    <form action="{{ route('admin.http-receive.store') }}" method="POST">
        @csrf
        <div class="m-head">Add HTTP Receive Connection <button type="button" onclick="this.closest('dialog').close()" aria-label="Close">&times;</button></div>
        <div class="m-body" style="grid-template-columns:1fr">
            <div class="zx-form">
                <label class="f" for="hr-name">Name <span class="req">*</span></label>
                <input type="text" id="hr-name" name="name" value="{{ old('name') }}" placeholder="e.g. Zong provider" required>

                <label class="f" for="hr-ips">Their IP(s) <span class="req">*</span></label>
                <input type="text" id="hr-ips" name="ip_whitelist" value="{{ old('ip_whitelist') }}" placeholder="1.2.3.4, 5.6.7.8" required>
                <p class="hint2">The provider's server address. Separate several with commas.</p>

                <label class="f" for="hr-map">Alias map (JSON) <span class="req">*</span></label>
                <textarea id="hr-map" name="field_map" rows="4" required style="font-family:var(--mono)">{{ old('field_map', $fieldMapExample) }}</textarea>
                <p class="hint2">Per-alias routing: which range and provider name each alias maps to. Use <code>{}</code> for none.</p>

                <label class="f" style="display:flex;gap:8px;align-items:center;font-weight:600">
                    <input type="checkbox" name="enabled" value="1" @checked(old('enabled', '1'))> Accept traffic immediately
                </label>
            </div>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="zx-btn blue">Save Connection</button>
        </div>
    </form>
</dialog>

@if ($errors->any())
    {{-- A failed save comes back here; reopen the dialog with the user's input. --}}
    <script>document.getElementById('addConn').showModal();</script>
@endif
@endsection
