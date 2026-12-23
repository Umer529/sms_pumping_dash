@extends('layouts.zenix')

@section('title', 'My Numbers')

@push('styles')
    <style>
        .filters-bar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .filters-bar select, .filters-bar input { min-width: 170px; }
        .muted { color: var(--ink-3); }
        .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
            padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
        .show-records select { width: auto; }
        .bulk-btns { display: flex; gap: 6px; }
    </style>
@endpush

@section('content')
{{-- Platform totals and the bulk tools are not a client's business. --}}
@php $isClient = auth()->user()->hasRole('client'); @endphp
<p class="info-lead">@if ($isClient)Numbers currently receiving traffic for your account.
    @elseif (auth()->user()->hasRole('admin'))All numbers on the platform: <strong>{{ number_format($totals->total) }}</strong> total &mdash;
    <strong>{{ number_format($totals->allocated) }}</strong> allocated to agents,
    <strong>{{ number_format($totals->free) }}</strong> free.
    @else{{ auth()->user()->hasRole('manager') ? 'Numbers held by your agents' : 'Your numbers' }}: <strong>{{ number_format($totals->total) }}</strong> total &mdash;
    <strong>{{ number_format($totals->with_client) }}</strong> given to clients,
    <strong>{{ number_format($totals->total - $totals->with_client) }}</strong> not yet given.@endif<br>
    <span style="font-size:13px">Abbreviations : SD - SMS Daily, SW - SMS Weekly</span></p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form filters-bar" id="filter-form">
            <select name="range_id">
                <option value="">Select Range</option>
                @foreach ($ranges as $range)
                    <option value="{{ $range->id }}" @selected(request('range_id') == $range->id)>{{ $range->name }}</option>
                @endforeach
            </select>
            @if ($agents->isNotEmpty())
                <select name="agent_id">
                    <option value="">Select Agent</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}" @selected(request('agent_id') == $agent->id)>{{ $agent->username }}</option>
                    @endforeach
                </select>
                <select name="client_id">
                    <option value="">Select Client</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected(request('client_id') == $client->id)>{{ $client->username }}</option>
                    @endforeach
                </select>
            @endif
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Number">
            <select name="status" style="min-width:90px">
                <option value="">All</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected(request('status') == $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
            <button class="zx-btn red">Filter</button>
            <button class="zx-btn orange" form="csv-form">CSV</button>
        </form>
        <form action="{{ route('numbers.export') }}" method="POST" id="csv-form">
            @csrf
            <input type="hidden" name="range_id" value="{{ request('range_id') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="search" value="{{ request('search') }}">
        </form>
    </div>
</div>

<form action="{{ route('numbers.bulk') }}" method="POST" id="bulk-form">
    @csrf
    <input type="hidden" name="action" id="bulk-action">
    <input type="hidden" name="agent_id" id="bulk-agent">
<div class="panel">
    <div class="head">My Numbers
        @if ($isClient)
            <button type="submit" formaction="{{ route('numbers.return') }}" class="zx-btn red"
                onclick="if (!zxChecked()) { alert('Select at least one number first.'); return false; } return confirm('Return the selected numbers to your agent? You will stop receiving SMS on them.')"><x-icon name="undo" size="16" /> Return</button>
        @endif
        @unless ($isClient)
        <span class="bulk-btns">
            <button type="button" class="zx-btn" style="background:var(--info)" onclick="zxBulk('allocate')"><x-icon name="check" size="16" /> Allocate</button>
            <button type="button" class="zx-btn red" onclick="zxBulk('unassign')"><x-icon name="undo" size="16" /> Un-assign</button>
            <button type="button" class="zx-btn red" onclick="zxBulk('delete')"><x-icon name="delete" size="16" style="vertical-align:-3px" /> Delete</button>
        </span>
        @endunless
    </div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            {{-- shortcut: "All" stops at 10,000 rows; raise it or stream a server export if lists outgrow that. --}}
            @foreach ([25, 50, 100, 500, 1000, 10000] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp === 10000 ? 'All (max 10,000)' : $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($numbers->isEmpty())
        <div class="zx-empty">No numbers found.</div>
    @else
        @include('partials.export-btns', ['name' => 'my-numbers'])
        <table>
            <tr>
                <th><input type="checkbox" onclick="document.querySelectorAll('.row-ck').forEach(c => c.checked = this.checked)"></th>
                <th>Range</th><th>Prefix</th><th>Number</th><th>Test</th><th>Agent</th><th>Term</th>
                <th>{{ auth()->user()->hasRole('client') ? 'My Payout' : 'Agent Payout' }}</th><th>Billing</th><th>Limits</th><th class="num">SMS</th><th>Action</th>
            </tr>
            @foreach ($numbers as $number)
                <tr>
                    <td><input type="checkbox" class="row-ck" name="ids[]" value="{{ $number->id }}"></td>
                    <td>{{ $number->range->name }}</td>
                    <td>{{ $number->range->prefix }}</td>
                    <td style="font-family:Consolas,monospace;font-weight:600">{{ $number->msisdn }}</td>
                    <td>@if ($number->status === 'test')<span class="badge test">TEST</span>@endif</td>
                    <td>
                        @if ($number->agent)
                            {{ $number->agent->username }}
                        @else
                            <span class="muted">unassigned</span>
                        @endif
                    </td>
                    {{-- A client sees its own rate and term, never the agent's. --}}
                    @php $mine = auth()->user()->hasRole('client'); @endphp
                    <td><span class="badge term">{{ ($mine ? $number->client_term : null) ?? $number->payment_term ?? $number->range->default_term ?? '7/7' }}</span></td>
                    <td>$&nbsp;{{ rtrim(rtrim(number_format((float) ($mine ? min($number->client_payout, $number->agent_payout) : $number->agent_payout), 4), '0'), '.') ?: '0' }}</td>
                    <td>{{ ucfirst($number->range->billing_cycle) }}</td>
                    <td>SD : <strong>{{ $number->range->daily_limit }}</strong> | SW : <strong>{{ $number->range->weekly_limit }}</strong></td>
                    <td class="num">{{ number_format($number->sms_count ?? 0) }}</td>
                    <td style="white-space:nowrap">
                        @can('update', $number)
                            <button type="submit" form="t-{{ $number->id }}"
                                    class="zx-btn {{ $number->status === 'test' ? '' : 'gray' }}"
                                    @if($number->status === 'test') style="background:var(--info)" @endif
                                    title="Toggle test status">T</button>
                        @endcan
                        @can('delete', $number)
                            <button type="submit" form="d-{{ $number->id }}" class="zx-btn red"
                                    onclick="return confirm('Delete this number?')"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</div>
</form>

@foreach ($numbers as $number)
    @can('update', $number)
        <form action="{{ route('numbers.toggleTest', $number) }}" method="POST" id="t-{{ $number->id }}">@csrf @method('PATCH')</form>
    @endcan
    @can('delete', $number)
        <form action="{{ route('numbers.destroy', $number) }}" method="POST" id="d-{{ $number->id }}">@csrf @method('DELETE')</form>
    @endcan
@endforeach

<div style="margin-top:8px">
    {{ $numbers->links() }}
</div>

<dialog id="agent-pick" class="zx-modal" style="width:420px">
    <div class="m-head"><span>Allocate selected numbers</span>
        <button type="button" onclick="this.closest('dialog').close()">&times;</button></div>
    <div class="m-body" style="grid-template-columns:1fr">
        <div>
            <label class="f" style="display:block;font-weight:700;margin:10px 0 6px">Agent</label>
            <select id="agent-pick-sel" style="width:100%;border:1px solid var(--line);border-radius:3px;padding:7px 10px">
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}">{{ $agent->username }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="m-foot">
        <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Close</button>
        <button type="button" class="zx-btn blue" onclick="zxBulkGo()">Allocate</button>
    </div>
</dialog>

<script>
    function zxChecked() { return document.querySelectorAll('.row-ck:checked').length; }
    function zxBulk(action) {
        if (!zxChecked()) { alert('Select at least one number first.'); return; }
        if (action === 'allocate') { document.getElementById('agent-pick').showModal(); return; }
        if (!confirm(action === 'delete' ? 'Delete the selected numbers?' : 'Release the selected numbers to the free pool?')) return;
        document.getElementById('bulk-action').value = action;
        document.getElementById('bulk-form').submit();
    }
    function zxBulkGo() {
        document.getElementById('bulk-action').value = 'allocate';
        document.getElementById('bulk-agent').value = document.getElementById('agent-pick-sel').value;
        document.getElementById('bulk-form').submit();
    }
</script>
@endsection
