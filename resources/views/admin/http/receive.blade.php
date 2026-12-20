@extends('layouts.zenix')

@section('title', 'HTTP Receive')

@section('content')
<div class="panel">
    <div class="head">How Receiving Works</div>
    <div class="body">
        <p><strong>Taking HTTP from a provider.</strong> Two things are exchanged and nothing else &mdash; no token,
            no key, no password.</p>
        <ol style="color:#444">
            <li>They give you <strong>their server IP</strong>. You add it below.</li>
            <li>You give them <strong>this URL</strong>: <span class="code-chip">{{ url('/api/apis') }}</span></li>
        </ol>
        <p class="hint" style="color:#888; margin-bottom:0">We recognise the provider by the address the SMS arrives
            from, so any request from a whitelisted IP is accepted. Anything else is refused and logged.</p>
    </div>
</div>

<div class="panel">
    <div class="head">
        <span>Receive Connections</span>
        <button class="zx-btn blue" onclick="document.getElementById('add-conn').toggleAttribute('open'); return false;">&#10753; Add connection</button>
    </div>
    <table>
        <tr><th>Name</th><th>Their IP(s)</th><th>Aliases</th><th>OK</th><th>Failed</th><th>Last hit</th><th>Status</th><th>Action</th></tr>
        @forelse ($connections as $conn)
            <tr>
                <td class="num">{{ $conn->name }}</td>
                <td><span class="code-chip">{{ implode(', ', $conn->getIps()) }}</span></td>
                <td>{{ implode(', ', array_keys($conn->field_map ?? [])) ?: '-' }}</td>
                <td>{{ number_format($conn->in_count) }}</td>
                <td>{{ number_format($conn->fail_count) }}</td>
                <td>{{ $conn->last_hit_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td><span class="badge {{ $conn->enabled ? 'enabled' : 'disabled' }}">{{ $conn->enabled ? 'enabled' : 'disabled' }}</span></td>
                <td>
                    <form action="{{ route('admin.http-receive.destroy', $conn) }}" method="POST" style="display:inline"
                          onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE') <button class="zx-btn red"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="zx-empty">No connections configured.</td></tr>
        @endforelse
    </table>
</div>

<details id="add-conn" class="panel" {{ $errors->any() ? 'open' : '' }}>
    <summary class="head" style="cursor:pointer">Add Connection</summary>
    <div class="body">
        <form action="{{ route('admin.http-receive.store') }}" method="POST" class="zx-form">
            @csrf
            <div class="row2"><label>Name</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="row2"><label>Their IP(s)</label>
                <input type="text" name="ip_whitelist" value="{{ old('ip_whitelist') }}" placeholder="1.2.3.4, 5.6.7.8" required></div>
            @php($fieldMapExample = json_encode(['zong' => ['range_id' => 1, 'provider' => 'Zong']]))
            <div class="row2"><label>Alias map (JSON)</label>
                <textarea name="field_map" rows="5" required>{{ old('field_map', $fieldMapExample) }}</textarea></div>
            <div class="row2"><label>Enabled</label>
                <span><input type="checkbox" name="enabled" value="1" checked> Accept traffic immediately.</span></div>
            <button class="zx-btn blue">Save Connection</button>
        </form>
    </div>
</details>

<div class="panel">
    <div class="head">What To Send Us</div>
    <div class="body">
        <div class="code-dark">GET {{ url('/api/apis') }}?number=93701306190&cli=Facebook&message=746251+is+your+code

200  {"status":"OK","id":1234}
202  {"status":"REJECTED","reason":"no range covers this number"}
403  {"status":"error","error":"ip 1.2.3.4 is not whitelisted"}</div>
        <p class="hint" style="color:#888; margin-bottom:0">POST with a JSON or form body works the same way. Common
            aliases are accepted automatically: <span class="code-chip">to</span> <span class="code-chip">msisdn</span>
            <span class="code-chip">destination</span> for the number, <span class="code-chip">from</span>
            <span class="code-chip">sender</span> <span class="code-chip">source</span> for the CLI, and
            <span class="code-chip">text</span> <span class="code-chip">msg</span> <span class="code-chip">content</span>
            <span class="code-chip">body</span> for the message.</p>
    </div>
</div>
@endsection
