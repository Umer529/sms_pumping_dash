@extends('layouts.zenix')

@section('title', 'SMPP Receive')

@section('content')
<p class="info-lead"><strong>SMPP Receive</strong> &mdash; connect the panel to a number provider / carrier so
incoming SMS reach your ranges. In <strong>Server mode (Recommended)</strong> the provider binds into the port you
open here; in <strong>Client mode</strong> the panel binds out to the provider's SMPP host.</p>

<div class="panel">
    <div class="head">
        <span>Receive Connections</span>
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
                        <form action="{{ route('admin.smpp.stop', $c) }}" method="POST" class="inline" style="display:inline">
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

@include('admin.smpp._modal', ['kind' => 'smpp_receive'])

<div class="panel">
    <div class="head">How to Connect</div>
    <div class="body">
        <p><strong>Inbound (Server Mode &mdash; Recommended):</strong> Providers connect TO this server to deliver SMS.</p>
        <div class="code-dark">host: (this server's address)
port: (the port of your receive connection row)
system_id / password: as configured on the connection
bind: transceiver or receiver</div>
        <p class="hint" style="color:#888; margin-bottom:0"><strong>Client Mode:</strong> If the provider requires us
            to dial out to their server, set Mode to <strong>Client</strong> and enter their Host IP and Port.</p>
    </div>
</div>
@endsection
