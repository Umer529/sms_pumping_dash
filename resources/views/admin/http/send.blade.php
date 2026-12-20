@extends('layouts.zenix')

@section('title', 'HTTP Send')

@section('content')
@php
    $zxIp = \App\Models\Setting::get('public_ip');
@endphp
<div class="panel">
    <div class="head">How Sending Works</div>
    <div class="body">
        <p style="margin-top:0"><strong>Giving HTTP to a customer.</strong> The mirror image of receiving.</p>
        <ol style="color:var(--ink-2)">
            <li>They give you <strong>their URL</strong>. You add it below and pick whose traffic to push.</li>
            <li>You give them <strong>our IP</strong>
                @if ($zxIp)(<span class="code-chip">{{ $zxIp }}</span>)@endif
                &mdash; they whitelist it.</li>
        </ol>
        <p class="hint" style="color:var(--ink-3); margin-bottom:0">Every delivered SMS for the selected account is POSTed to their URL as JSON (number, cli, message, received_at), with up to 3 attempts.</p>
    </div>
</div>

<div class="panel">
    <div class="head">
        <span>Send Connections</span>
        <button type="button" class="zx-btn blue" onclick="document.getElementById('addConn').showModal()">+ Add Connection</button>
    </div>
    <table>
        <tr><th>Name</th><th>Their URL</th><th>Account</th><th class="num">OK</th><th class="num">Failed</th><th>Last hit</th><th>Status</th><th>Action</th></tr>
        @forelse ($connections as $c)
            <tr>
                <td style="font-weight:600">{{ $c->name }}</td>
                <td><span class="code-chip">{{ $c->url }}</span></td>
                <td>{{ $c->owner?->username ?? 'All traffic' }}</td>
                <td class="num">{{ number_format($c->out_count) }}</td>
                <td class="num">{{ number_format($c->fail_count) }}</td>
                <td style="white-space:nowrap">{{ $c->last_hit_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td><span class="badge {{ $c->enabled ? 'enabled' : 'disabled' }}">{{ $c->enabled ? 'ENABLED' : 'DISABLED' }}</span></td>
                <td>
                    <form action="{{ route('admin.http-send.destroy', $c) }}" method="POST" style="display:inline"
                          onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE') <button class="zx-btn red" title="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="zx-empty">No connections yet.</td></tr>
        @endforelse
    </table>
</div>

<dialog class="zx-modal" id="addConn" style="width:640px">
    <form action="{{ route('admin.http-send.store') }}" method="POST">
        @csrf
        <div class="m-head">Add HTTP Send Connection <button type="button" onclick="this.closest('dialog').close()" aria-label="Close">&times;</button></div>
        <div class="m-body" style="grid-template-columns:1fr">
            <div class="zx-form">
                <label class="f" for="hs-name">Name <span class="req">*</span></label>
                <input type="text" id="hs-name" name="name" value="{{ old('name') }}" placeholder="e.g. Customer panel" required>

                <label class="f" for="hs-url">Their URL <span class="req">*</span></label>
                <input type="url" id="hs-url" name="url" value="{{ old('url') }}" placeholder="https://customer-panel.com/api/receive" required>

                <label class="f" for="hs-owner">Whose traffic</label>
                <select id="hs-owner" name="owner_id">
                    <option value="">All traffic</option>
                    @foreach ($accounts as $a)
                        <option value="{{ $a->id }}" @selected((int) old('owner_id') === $a->id)>{{ $a->role }} - {{ $a->username }}</option>
                    @endforeach
                </select>
                <p class="hint2">Delivered SMS of this account (and everyone under it) are pushed to their URL. Leave as all traffic to push everything.</p>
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
