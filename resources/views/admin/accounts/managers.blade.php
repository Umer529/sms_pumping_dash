@extends('layouts.zenix')

@section('title', 'Manage Manager')

@push('styles')
    <style>
        .acc-search { display: flex; gap: 10px; flex-wrap: wrap; }
        .acc-search input[name=q] { flex: 2; min-width: 240px; }
        .acc-search select { width: auto; min-width: 140px; }
        .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
            padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
        .show-records select { width: auto; }
        .pw-form input { width: 120px; }
    </style>
@endpush

@section('content')
<p class="info-lead">Managers sit between you and the agents: Admin &rarr; Manager &rarr; Agent &rarr; Client.
A manager allocates numbers from the global pool to its own agents and monitors their traffic, but cannot
create ranges, import numbers or touch SMPP/HTTP settings.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form acc-search">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search username / company / email">
            <select name="status">
                <option value="">Any status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="disabled" @selected(request('status') === 'disabled')>Disabled</option>
            </select>
            <button class="zx-btn blue">Search</button>
            <a href="{{ route('admin.managers.index') }}" class="zx-btn gray">Reset</a>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Manager Accounts
        <span class="actions"><button type="button" class="zx-btn green" onclick="document.getElementById('create-manager').showModal()"><x-icon name="add" size="16" /> Create Manager</button></span>
    </div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            @foreach ([25, 50, 100] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($managers->isEmpty())
        <div class="zx-empty">No manager accounts yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Username</th><th>Name</th><th>Company</th><th>Email</th><th>Currency</th>
                    <th class="num">Agents</th><th class="num">Numbers</th><th class="num">SMS 30d</th>
                    <th>Last Login</th><th>Status</th><th>Action</th>
                </tr>
                @foreach ($managers as $m)
                    <tr>
                        <td style="font-weight:600">{{ $m->username }}</td>
                        <td>{{ $m->name ?: '-' }}</td>
                        <td>{{ $m->company ?: '-' }}</td>
                        <td>{{ $m->email ?: '-' }}</td>
                        <td>{{ $m->currency }}</td>
                        <td class="num">{{ $m->agents_count }}</td>
                        <td class="num">{{ $m->numbers_count }}</td>
                        <td class="num">{{ $m->sms_30d }}</td>
                        <td>{{ $m->last_login_at?->format('Y-m-d H:i:s') ?? 'never' }}</td>
                        <td><span class="badge {{ $m->status === 'active' ? 'delivered' : 'disabled' }}">{{ ucfirst($m->status) }}</span></td>
                        <td style="white-space:nowrap">
                            <form method="POST" action="{{ route('admin.managers.password', $m) }}" class="pw-form" style="display:inline"
                                  onsubmit="const p = prompt('New password for {{ $m->username }} (min 6 chars):'); if (!p) return false; this.password.value = p;">
                                @csrf @method('PUT')
                                <input type="hidden" name="password">
                                <button class="zx-btn gray">Password</button>
                            </form>
                            <form method="POST" action="{{ route('admin.managers.toggle', $m) }}" style="display:inline">
                                @csrf @method('PATCH')
                                <button class="zx-btn {{ $m->status === 'active' ? 'red' : 'green' }}">{{ $m->status === 'active' ? 'Disable' : 'Enable' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.managers.destroy', $m) }}" style="display:inline"
                                  onsubmit="return confirm('Delete manager {{ $m->username }}? Its agents fall back to the admin pool.')">
                                @csrf @method('DELETE')
                                <button class="zx-btn red">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $managers->firstItem() }} to {{ $managers->lastItem() }} of {{ $managers->total() }} entries</div>
    @endif
    {{ $managers->links() }}
</div>

<div class="panel">
    <div class="head">Agent &rarr; Manager Assignment</div>
    @if ($agents->isEmpty())
        <div class="zx-empty">No agent accounts yet.</div>
    @else
        <table>
            <tr><th>Agent</th><th>Status</th><th>Current Manager</th><th>Move To</th></tr>
            @foreach ($agents as $a)
                <tr>
                    <td style="font-weight:600">{{ $a->username }}</td>
                    <td><span class="badge {{ $a->status === 'active' ? 'delivered' : 'disabled' }}">{{ ucfirst($a->status) }}</span></td>
                    <td>{{ $a->parent?->role === 'manager' ? $a->parent->username : '- none -' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.managers.assign') }}" class="zx-form" style="display:flex;gap:8px;margin:0">
                            @csrf
                            <input type="hidden" name="agent_id" value="{{ $a->id }}">
                            <select name="manager_id" style="width:auto;min-width:160px">
                                <option value="">- no manager -</option>
                                @foreach ($managerOptions as $mo)
                                    <option value="{{ $mo->id }}" @selected($a->parent?->role === 'manager' && $a->parent_id === $mo->id)>{{ $mo->username }}</option>
                                @endforeach
                            </select>
                            <button class="zx-btn blue">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
    {{ $agents->links() }}
</div>

<dialog id="create-manager" class="zx-modal">
    <form method="POST" action="{{ route('admin.managers.store') }}" class="zx-form">
        @csrf
        <div class="m-head">Create Manager
            <button type="button" onclick="this.closest('dialog').close()">&times;</button></div>
        <div class="m-body">
            <div><label class="f">Username <span class="req">*</span></label>
                <input type="text" name="username" value="{{ old('username') }}" required>
                <div class="hint2">3-32 letters, digits, . - _</div></div>
            <div><label class="f">Full name</label>
                <input type="text" name="name" value="{{ old('name') }}"></div>
            <div><label class="f">Password <span class="req">*</span></label>
                <input type="password" name="password" required>
                <div class="hint2">at least 6 characters</div></div>
            <div><label class="f">Confirm password <span class="req">*</span></label>
                <input type="password" name="password_confirmation" required></div>
            <div><label class="f">Email</label>
                <input type="email" name="email" value="{{ old('email') }}"></div>
            <div><label class="f">Company</label>
                <input type="text" name="company" value="{{ old('company') }}"></div>
            <div><label class="f">Currency</label>
                <select name="currency">
                    @foreach (['USD', 'EUR', 'GBP'] as $c)
                        <option value="{{ $c }}" @selected(old('currency', 'USD') === $c)>{{ $c }}</option>
                    @endforeach
                </select></div>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="zx-btn green">Create Manager</button>
        </div>
    </form>
</dialog>

@if ($errors->any())
    <script>document.getElementById('create-manager').showModal();</script>
@endif
@endsection
