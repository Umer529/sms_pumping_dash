@extends('layouts.zenix')

@section('title', 'HTTP Send')

@section('content')
<div class="panel">
    <div class="head">How Sending Works</div>
    <div class="body">
        <p><strong>Giving HTTP to a customer.</strong> The mirror image of receiving.</p>
        <ol style="color:#444">
            <li>They give you <strong>their URL</strong>. You add it below and pick whose traffic to push.</li>
            <li>You give them <strong>our IP</strong>
                @php($zxIp = \App\Models\Setting::get('public_ip'))
                @if ($zxIp)(<span class="code-chip">{{ $zxIp }}</span>)@endif
                &mdash; they whitelist it.</li>
        </ol>
        <p class="hint" style="color:#888; margin-bottom:0">Every SMS for the selected account is pushed to their URL as it arrives.</p>
    </div>
</div>

<div class="panel">
    <div class="head">
        <span>Send Connections</span>
        <button class="zx-btn blue" onclick="document.getElementById('add-conn').toggleAttribute('open'); return false;">&#10753; Add connection</button>
    </div>
    <table>
        <tr><th>Name</th><th>Their URL</th><th>OK</th><th>Failed</th><th>Last hit</th><th>Status</th><th>Action</th></tr>
        @forelse ($connections as $c)
            <tr>
                <td class="num">{{ $c->name }}</td>
                <td>{{ $c->url }}</td>
                <td>{{ number_format($c->out_count) }}</td>
                <td>{{ number_format($c->fail_count) }}</td>
                <td>{{ $c->last_hit_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td><span class="badge {{ $c->enabled ? 'enabled' : 'disabled' }}">{{ $c->enabled ? 'enabled' : 'disabled' }}</span></td>
                <td>
                    <form action="{{ route('admin.http-send.destroy', $c) }}" method="POST" style="display:inline"
                          onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE') <button class="zx-btn red"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="zx-empty">No connections yet.</td></tr>
        @endforelse
    </table>
</div>

<details id="add-conn" class="panel" {{ $errors->any() ? 'open' : '' }}>
    <summary class="head" style="cursor:pointer">Add Connection</summary>
    <div class="body">
        <form action="{{ route('admin.http-send.store') }}" method="POST" class="zx-form">
            @csrf
            <div class="row2"><label>Name</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="row2"><label>Their URL</label>
                <input type="text" name="url" value="{{ old('url') }}" placeholder="https://customer-panel.com/api/receive" required></div>
            <button class="zx-btn blue">Save Connection</button>
        </form>
    </div>
</details>
@endsection
