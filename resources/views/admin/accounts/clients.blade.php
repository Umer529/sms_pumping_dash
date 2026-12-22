@extends('layouts.zenix')

@section('title', 'Client Accounts')

@push('styles')
    <style>
        .acc-search { display: flex; gap: 10px; flex-wrap: wrap; }
        .acc-search input[name=q] { flex: 2; min-width: 240px; }
        .acc-search select { width: auto; min-width: 180px; }
        .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
            padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
        .show-records select { width: auto; }
        .setpw { display: flex; gap: 6px; align-items: center; }
        .setpw input { width: 130px; }
    </style>
@endpush

@section('content')
<p class="info-lead">Client accounts created by agents. You can disable a client or reset its password from here.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form acc-search">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search username">
            <select name="agent_id">
                <option value="">All agents</option>
                @foreach ($agentOptions as $ao)
                    <option value="{{ $ao->id }}" @selected((int) request('agent_id') === $ao->id)>{{ $ao->username }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Search</button>
            <a href="{{ route('admin.clients.index') }}" class="zx-btn gray">Reset</a>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Client Accounts</div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            @foreach ([25, 50, 100] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($clients->isEmpty())
        <div class="zx-empty">No client accounts yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Username</th><th>Owner Agent</th><th>Company</th><th>Email</th>
                    <th class="num">Numbers</th><th class="num">SMS 30d</th><th class="num">Balance</th>
                    <th>Last Login</th><th>Status</th><th>Action</th>
                </tr>
                @foreach ($clients as $c)
                    <tr>
                        <td style="font-weight:600">{{ $c->username }}</td>
                        <td>{{ $c->parent?->username ?? '-' }}</td>
                        <td>{{ $c->company ?: '-' }}</td>
                        <td>{{ $c->email ?: '-' }}</td>
                        <td class="num">{{ $c->numbers_count }}</td>
                        <td class="num">{{ $c->sms_30d }}</td>
                        <td class="num">$&nbsp;{{ number_format($c->balance_cents / 100, 2) }}</td>
                        <td>{{ $c->last_login_at?->format('Y-m-d H:i:s') ?? 'never' }}</td>
                        <td><span class="badge {{ $c->status === 'active' ? 'delivered' : 'disabled' }}">{{ ucfirst($c->status) }}</span></td>
                        <td style="white-space:nowrap">
                            <div class="setpw">
                                <form method="POST" action="{{ route('admin.clients.password', $c) }}" class="setpw">
                                    @csrf @method('PUT')
                                    <input type="password" name="password" placeholder="new password" required minlength="6">
                                    <button class="zx-btn orange">Set</button>
                                </form>
                                <form method="POST" action="{{ route('admin.clients.toggle', $c) }}" style="display:inline">
                                    @csrf @method('PATCH')
                                    <button class="zx-btn gray" title="{{ $c->status === 'active' ? 'Disable' : 'Enable' }}"><x-icon name="power" size="16" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $clients->firstItem() }} to {{ $clients->lastItem() }} of {{ $clients->total() }} entries</div>
    @endif
    {{ $clients->links() }}
</div>
@endsection
