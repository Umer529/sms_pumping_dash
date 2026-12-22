@extends('layouts.zenix')

@section('title', 'Manage Agent')

@push('styles')
    <style>
        .acc-search { display: flex; gap: 10px; flex-wrap: wrap; }
        .acc-search input[name=q] { flex: 2; min-width: 240px; }
        .acc-search select { width: auto; min-width: 140px; }
        .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
            padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
        .show-records select { width: auto; }
        .num-link { color: #2a7cc3; font-weight: 600; text-decoration: none; }
    </style>
@endpush

@section('content')
<p class="info-lead">Create and manage agent accounts. Each agent logs in from the same login page and sees only
its own numbers, clients and traffic.</p>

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
            <a href="{{ route('admin.agents.index') }}" class="zx-btn gray">Reset</a>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Agent Accounts
        <span class="actions"><a href="{{ route('admin.agents.create') }}" class="zx-btn green"><x-icon name="add" size="16" /> Create Agent</a></span>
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
    @if ($agents->isEmpty())
        <div class="zx-empty">No agent accounts yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Username</th><th>Name</th><th>Company</th><th>Email</th><th>Currency</th>
                    <th class="num">Numbers</th><th class="num">Clients</th><th class="num">SMS 30d</th>
                    <th class="num">Balance</th><th>Last Login</th><th>Status</th><th>Action</th>
                </tr>
                @foreach ($agents as $a)
                    <tr>
                        <td style="font-weight:600">{{ $a->username }}</td>
                        <td>{{ $a->name ?: '-' }}</td>
                        <td>{{ $a->company ?: '-' }}</td>
                        <td>{{ $a->email ?: '-' }}</td>
                        <td>{{ $a->currency }}</td>
                        <td class="num"><a class="num-link" href="{{ route('numbers.index', ['agent_id' => $a->id]) }}">{{ number_format($a->numbers_count) }}</a></td>
                        <td class="num">{{ $a->clients_count }}</td>
                        <td class="num">{{ $a->sms_30d }}</td>
                        <td class="num">$&nbsp;{{ number_format($a->balance_cents / 100, 2) }}</td>
                        <td>{{ $a->last_login_at?->format('Y-m-d H:i:s') ?? 'never' }}</td>
                        <td><span class="badge {{ $a->status === 'active' ? 'delivered' : 'disabled' }}">{{ ucfirst($a->status) }}</span></td>
                        <td style="white-space:nowrap">
                            <a href="{{ route('admin.agents.edit', $a) }}" class="zx-btn orange" title="Edit" aria-label="Edit"><x-icon name="edit" size="16" /></a>
                            <form method="POST" action="{{ route('admin.agents.toggle', $a) }}" style="display:inline">
                                @csrf @method('PATCH')
                                <button class="zx-btn gray" title="{{ $a->status === 'active' ? 'Disable' : 'Enable' }}"><x-icon name="power" size="16" /></button>
                            </form>
                            <form method="POST" action="{{ route('admin.agents.destroy', $a) }}" style="display:inline"
                                  onsubmit="return confirm('Delete agent {{ $a->username }}? Its numbers return to the pool.')">
                                @csrf @method('DELETE')
                                <button class="zx-btn red" title="Delete" aria-label="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $agents->firstItem() }} to {{ $agents->lastItem() }} of {{ $agents->total() }} entries</div>
    @endif
    {{ $agents->links() }}
</div>
@endsection
