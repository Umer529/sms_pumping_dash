@extends('layouts.zenix')

@section('title', 'SMPP Send')

@section('content')
<p class="info-lead"><strong>SMPP Send</strong> &mdash; send SMS to your customers / partners / SMSC gateways. In
<strong>Client mode (Recommended)</strong> the panel binds out to their SMPP server/host to send SMS; in
<strong>Server mode</strong> they bind into the port you open here.</p>

<div class="panel">
    <div class="head">
        <span>Send Connections</span>
        <button class="zx-btn blue" onclick="zxConnAdd()"><x-icon name="add" size="16" /> Add Connection</button>
    </div>
    <table>
        <tr><th>Name</th><th>Mode</th><th>Host:Port</th><th>System ID</th><th>Owner</th><th>State</th><th>MO</th><th>MT</th><th>Action</th></tr>
        @forelse ($connections as $c)
            @include('admin.smpp._row', ['c' => $c])
        @empty
            <tr><td colspan="9" class="zx-empty">No connections yet.</td></tr>
        @endforelse
    </table>
</div>

@include('admin.smpp._modal', ['kind' => 'smpp_send'])

<div class="panel">
    <div class="head">How to Connect</div>
    <div class="body">
        <p><strong>Outbound (Client Mode &mdash; Recommended for Send):</strong> We dial OUT and connect to your
            customer's / provider's SMPP server to send SMS.</p>
        <ul style="color:var(--ink)">
            <li>Click <strong>Add Connection</strong> &rarr; Mode: <strong>Client</strong></li>
            <li>Enter their <strong>Host IP</strong>, <strong>Port</strong>, <strong>System ID</strong>, and <strong>Password</strong></li>
            <li>Save &amp; Start: our panel connects to their server and delivers SMS.</li>
        </ul>
        <p class="hint" style="color:var(--ink-3); margin-bottom:0"><strong>Server Mode:</strong> if your customer connects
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
            <button class="zx-btn orange"><x-icon name="mail" size="16" /> Send Test</button>
        </form>
    </div>
</div>
@endsection
