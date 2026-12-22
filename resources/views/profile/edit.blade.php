@extends('layouts.zenix')

@section('title', 'My Profile')

@push('styles')
    <style>
        .profile-grid { display: grid; grid-template-columns: 3fr 2fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .profile-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
<div class="profile-grid">
    <div>
        <div class="panel">
            <div class="head">My Profile</div>
            <div class="body">
                <form action="{{ route('profile.update') }}" method="POST" class="zx-form">
                    @csrf @method('PUT')
                    <div class="row2"><label>Username</label>
                        <input type="text" value="{{ $user->username }}" disabled style="background:var(--surface-2)"></div>
                    <div class="row2"><label>Full Name</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"></div>
                    <div class="row2"><label>Email / Company</label>
                        <span>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" placeholder="Email" style="margin-bottom:6px">
                            <input type="text" name="company" value="{{ old('company', $user->company) }}" placeholder="Company">
                        </span></div>
                    <div class="row2"><label>Phone / Skype</label>
                        <span>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Phone" style="margin-bottom:6px">
                            <input type="text" name="skype" value="{{ old('skype', $user->skype) }}" placeholder="Skype">
                        </span></div>
                    <div class="row2"><label>Address / Country</label>
                        <span>
                            <input type="text" name="address" value="{{ old('address', $user->address) }}" placeholder="Address" style="margin-bottom:6px">
                            <input type="text" name="country" value="{{ old('country', $user->country) }}" placeholder="Country (2 letters)" maxlength="2">
                        </span></div>
                    <button class="zx-btn blue">Save Profile</button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="head">Change Password</div>
            <div class="body">
                <form action="{{ route('profile.password') }}" method="POST" class="zx-form">
                    @csrf @method('PUT')
                    <div class="row2"><label>Current Password</label>
                        <input type="password" name="current_password" required></div>
                    <div class="row2"><label>New Password</label>
                        <input type="password" name="password" required></div>
                    <div class="row2"><label>Confirm New Password</label>
                        <input type="password" name="password_confirmation" required></div>
                    <button class="zx-btn blue">Change Password</button>
                </form>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="head">Account</div>
            <table>
                <tr><td>Role</td><td class="num">{{ $user->role === 'admin' ? 'Administrator Panel' : ucfirst($user->role) }}</td></tr>
                <tr><td>API Token</td><td class="num" style="font-family:Consolas,monospace">{{ $user->api_token ?? '-' }}</td></tr>
                <tr><td>Created</td><td class="num">{{ $user->created_at->format('Y-m-d H:i:s') }}</td></tr>
                <tr><td>Last login</td><td class="num">{{ $user->last_login_at?->format('Y-m-d H:i:s') ?? '-' }}</td></tr>
                <tr><td>Last IP</td><td class="num">{{ $user->last_ip ?? '-' }}</td></tr>
            </table>
            <div class="body">
                <form action="{{ route('profile.token') }}" method="POST"
                      onsubmit="return confirm('Regenerate the API token? The old one stops working.')">
                    @csrf
                    <button class="zx-btn gray">Regenerate API Token</button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="head">Recent Activity</div>
            @if ($activity->isEmpty())
                <div class="zx-empty">No activity recorded yet.</div>
            @else
                <table>
                    <tr><th>When</th><th>Action</th><th>Detail</th></tr>
                    @foreach ($activity as $row)
                        <tr>
                            <td>{{ $row->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $row->action }}</td>
                            <td>{{ $row->detail ?? '-' }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
