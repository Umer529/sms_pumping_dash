@extends('layouts.zenix')

@section('title', $agent ? 'Edit Agent' : 'Create Agent')

@push('styles')
    <style>
        .agent-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .agent-grid { grid-template-columns: 1fr; } }
        .pair2 { display: flex; gap: 10px; }
        .pair2 > * { flex: 1; }
        .info-table td { padding: 10px 14px; }
        .info-table td:first-child { font-weight: 600; width: 40%; }
    </style>
@endpush

@section('content')
<div class="agent-grid">
    <div class="panel">
        <div class="head">{{ $agent ? 'Edit Agent: ' . strtoupper($agent->username) : 'Create Agent Account' }}</div>
        <div class="body">
            <form method="POST" class="zx-form"
                  action="{{ $agent ? route('admin.agents.update', $agent) : route('admin.agents.store') }}">
                @csrf
                @if ($agent) @method('PUT') @endif

                <div class="row2"><label>Username <span class="req">*</span></label>
                    <span>
                        <input type="text" name="username" value="{{ old('username', $agent?->username) }}" required>
                        <small style="color:var(--ink-3)">3-32 characters: letters, numbers, dot, underscore, hyphen.</small>
                    </span></div>
                <div class="row2"><label>Password @unless($agent)<span class="req">*</span>@endunless</label>
                    <span class="pair2">
                        <input type="password" name="password" placeholder="{{ $agent ? 'leave blank to keep current' : 'Password' }}" @unless($agent) required @endunless>
                        <input type="password" name="password_confirmation" placeholder="Confirm password">
                    </span></div>
                <div class="row2"><label>Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $agent?->name) }}"></div>
                <div class="row2"><label>Company / Email</label>
                    <span class="pair2">
                        <input type="text" name="company" value="{{ old('company', $agent?->company) }}" placeholder="Company">
                        <input type="email" name="email" value="{{ old('email', $agent?->email) }}" placeholder="Email">
                    </span></div>
                <div class="row2"><label>Phone / Skype</label>
                    <span class="pair2">
                        <input type="text" name="phone" value="{{ old('phone', $agent?->phone) }}" placeholder="Phone">
                        <input type="text" name="skype" value="{{ old('skype', $agent?->skype) }}" placeholder="Skype">
                    </span></div>
                <div class="row2"><label>Address / Country</label>
                    <span class="pair2">
                        <input type="text" name="address" value="{{ old('address', $agent?->address) }}" placeholder="Address">
                        <input type="text" name="country" value="{{ old('country', $agent?->country) }}" placeholder="Country (2-letter code)" maxlength="2">
                    </span></div>
                <div class="row2"><label>Currency</label>
                    <select name="currency" style="width:auto">
                        @foreach (['USD', 'EUR', 'GBP'] as $c)
                            <option value="{{ $c }}" @selected(old('currency', $agent->currency ?? 'USD') === $c)>{{ $c }}</option>
                        @endforeach
                    </select></div>
                <div class="row2"><label>Status</label>
                    <label style="font-weight:400"><input type="checkbox" name="active" value="1"
                        @checked(old('active', ($agent->status ?? 'active') === 'active'))> Account active</label></div>

                <div style="margin-top:14px">
                    <button class="zx-btn blue">{{ $agent ? 'Save Changes' : 'Create Agent' }}</button>
                    <a href="{{ route('admin.agents.index') }}" class="zx-btn gray">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    @if ($agent)
        <div class="panel">
            <div class="head">Account Info</div>
            <table class="info-table">
                <tr><td>API Token</td><td style="word-break:break-all">{{ $agent->api_token ?: '-' }}</td></tr>
                <tr><td>Balance</td><td>$&nbsp;{{ number_format($agent->balance_cents / 100, 2) }}</td></tr>
                <tr><td>Created</td><td>{{ $agent->created_at?->format('Y-m-d H:i:s') }}</td></tr>
                <tr><td>Last login</td><td>{{ $agent->last_login_at?->format('Y-m-d H:i:s') ?? 'never' }}</td></tr>
                <tr><td>Last IP</td><td>{{ $agent->last_ip ?: '-' }}</td></tr>
            </table>
        </div>
    @endif
</div>
@endsection
