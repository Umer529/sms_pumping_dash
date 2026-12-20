@extends('layouts.zenix')

@section('title', 'SMPP Send')

@section('content')
<p class="info-lead"><strong>SMPP Send</strong> &mdash; send SMS to your customers / partners / SMSC gateways. In
<strong>Client mode (Recommended)</strong> the panel binds out to their SMPP server/host to send SMS; in
<strong>Server mode</strong> they bind into the port you open here.</p>

<div class="panel">
    <div class="head">
        <span>Send Connections</span>
        <button class="zx-btn blue" onclick="document.getElementById('add-conn').showModal()">&#10753; Add Connection</button>
    </div>
    <table>
        <tr><th>Name</th><th>Mode</th><th>Host:Port</th><th>System ID</th><th>State</th><th>MO</th><th>MT</th><th>Action</th></tr>
        @forelse ($connections as $c)
            <tr>
                <td class="num">{{ $c->name }}</td>
                <td><span class="badge mode">{{ $c->mode }}</span></td>
                <td>{{ $c->host ?: '0.0.0.0' }}:{{ $c->port }}</td>
                <td>{{ $c->system_id }}</td>
                <td><span class="badge {{ $c->enabled ? ($c->state === 'bound' ? 'online' : $c->state) : 'stopped' }}">
                    {{ $c->enabled ? ($c->state === 'bound' ? 'online' : $c->state) : 'stopped' }}</span></td>
                <td>{{ number_format($c->in_count) }}</td>
                <td>{{ number_format($c->out_count) }}</td>
                <td>
                    @if ($c->enabled)
                        <form action="{{ route('admin.smpp.stop', $c) }}" method="POST" style="display:inline">
                            @csrf <button class="zx-btn gray">Stop</button></form>
                    @else
                        <form action="{{ route('admin.smpp.restart', $c) }}" method="POST" style="display:inline">
                            @csrf <button class="zx-btn green">Restart</button></form>
                    @endif
                    <form action="{{ route('admin.smpp.destroy', $c) }}" method="POST" style="display:inline"
                          onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE') <button class="zx-btn red">&#128465;</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="zx-empty">No connections yet.</td></tr>
        @endforelse
    </table>
</div>

@include('admin.smpp._modal', ['kind' => 'smpp_send'])

<div class="panel">
    <div class="head">How to Connect</div>
    <div class="body">
        <p><strong>Outbound (Client Mode &mdash; Recommended for Send):</strong> We dial OUT and connect to your
            customer's / provider's SMPP server to send SMS.</p>
        <ul style="color:#444">
            <li>Click <strong>Add Connection</strong> &rarr; Mode: <strong>Client</strong></li>
            <li>Enter their <strong>Host IP</strong>, <strong>Port</strong>, <strong>System ID</strong>, and <strong>Password</strong></li>
            <li>Save &amp; Start: our panel connects to their server and delivers SMS.</li>
        </ul>
        <p class="hint" style="color:#888; margin-bottom:0"><strong>Server Mode:</strong> if your customer connects
            into your server instead, they connect to <span class="code-chip">(this host):(port)</span> with their credentials.</p>
    </div>
</div>

<div class="panel">
    <div class="head">Send Test SMS</div>
    <div class="body">
        <form action="{{ route('admin.smpp.test') }}" method="POST" class="zx-form">
            @csrf
            <div class="row2"><label>Connection</label>
                <select name="connection_id" required>
                    <option value="">-- Select Connection --</option>
                    @foreach ($connections as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select></div>
            <div class="row2"><label>Source (CLI)</label><input type="text" name="cli" placeholder="e.g. TestSMS"></div>
            <div class="row2"><label>Destination</label><input type="text" name="destination" placeholder="e.g. 8801712345678" required></div>
            <div class="row2"><label>Message</label><input type="text" name="message" placeholder="Test SMS message" required></div>
            <button class="zx-btn orange">&#9993; Send Test</button>
        </form>
    </div>
</div>
@endsection
