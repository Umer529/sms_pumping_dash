@extends('layouts.zenix')

@section('title', 'Test Account Management')

@push('styles')
    <style>
        .test-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .test-grid { grid-template-columns: 1fr; } }
        .acct-row { border-bottom: 1px solid var(--line); padding: 16px; }
        .acct-row:last-child { border-bottom: none; }
        .acct-fields { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        @media (max-width: 1300px) { .acct-fields { grid-template-columns: repeat(2, 1fr); } }
        .acct-meta { color: var(--ink-3); font-size: 12px; margin-top: 10px; display: flex; gap: 8px;
            align-items: center; flex-wrap: wrap; }
        .token-chip { background: var(--surface-2); color: var(--ink-2); font-family: Consolas, monospace;
            font-size: 11px; padding: 2px 8px; border-radius: 3px; }
        .acct-actions { margin-top: 10px; display: flex; gap: 8px; align-items: center; }
    </style>
@endpush

@section('content')
<p class="info-lead">Test accounts are used to verify ranges before going live. Change their username or
password here at any time.</p>

<div class="test-grid">
    <div class="panel">
        <div class="head">Create Test Account</div>
        <div class="body">
            <form method="POST" action="{{ route('admin.test-accounts.store') }}" class="zx-form">
                @csrf
                <div class="row2"><label>Username <span class="req">*</span></label>
                    <input type="text" name="username" value="{{ old('username') }}" required></div>
                <div class="row2"><label>Password <span class="req">*</span></label>
                    <input type="password" name="password" required></div>
                <div class="row2"><label>Confirm Password</label>
                    <input type="password" name="password_confirmation"></div>
                <div class="row2"><label>Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}"></div>
                <div class="row2"><label>Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"></div>
                <button class="zx-btn blue">Create Test Account</button>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="head">Test Accounts</div>
        @if ($accounts->isEmpty())
            <div class="zx-empty">No test accounts yet. Create one on the left.</div>
        @else
            @foreach ($accounts as $acct)
                <div class="acct-row">
                    <form method="POST" action="{{ route('admin.test-accounts.update', $acct) }}" class="zx-form">
                        @csrf @method('PUT')
                        <div class="acct-fields">
                            <input type="text" name="username" value="{{ $acct->username }}" required>
                            <input type="password" name="password" placeholder="leave blank to keep">
                            <input type="text" name="name" value="{{ $acct->name }}" placeholder="Full name">
                            <input type="email" name="email" value="{{ $acct->email }}" placeholder="Email">
                        </div>
                        <div class="acct-actions">
                            <label style="font-weight:400"><input type="checkbox" name="active" value="1"
                                @checked($acct->status === 'active')> Active</label>
                            <button class="zx-btn blue">Save Credentials</button>
                        </div>
                    </form>
                    <div class="acct-meta">
                        Created {{ $acct->created_at?->format('Y-m-d H:i') }} |
                        Last login {{ $acct->last_login_at?->format('Y-m-d H:i') ?? 'never' }} |
                        API token <span class="token-chip">{{ $acct->api_token ?: '-' }}</span>
                        <form method="POST" action="{{ route('admin.test-accounts.destroy', $acct) }}" style="margin-left:auto"
                              onsubmit="return confirm('Delete test account {{ $acct->username }}?')">
                            @csrf @method('DELETE')
                            <button class="zx-btn red">Delete this account</button>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
