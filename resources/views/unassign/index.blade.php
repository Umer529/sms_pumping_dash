@extends('layouts.zenix')

@section('title', 'Unassign Numbers')

@push('styles')
    <style>
        .un-filter { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:12px 14px;
            background:var(--surface-2); border-bottom:1px solid var(--line) }
        .un-filter label { display:block; font-size:11px; font-weight:700; color:var(--ink-2);
            text-transform:uppercase; margin-bottom:4px }
        .un-filter select, .un-filter input { padding:6px 8px; border:1px solid var(--line); border-radius:3px }
        .blk-links a { font-size:11px; margin-right:8px; white-space:nowrap }
    </style>
@endpush

@section('content')
<p class="info-lead"><strong>Unassign Numbers</strong> &mdash; take numbers back from an agent. Filter by
<strong>Agent</strong> to see which ranges they hold, or by <strong>Range</strong> to see which agents have numbers in
that range. You can unassign a whole block at once or select specific numbers.</p>

<div class="panel">
    <div class="head">Filter</div>
    <form method="GET" class="un-filter">
        <div><label>Agent</label>
            <select name="agent_id">
                <option value="">-- All Agents --</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}" @selected($agentId === $agent->id)>{{ $agent->username }}</option>
                @endforeach
            </select></div>
        <div><label>Range</label>
            <select name="range_id">
                <option value="">-- All Ranges --</option>
                @foreach ($ranges as $range)
                    <option value="{{ $range->id }}" @selected($rangeId === $range->id)>{{ $range->name }}</option>
                @endforeach
            </select></div>
        <div><label>Number</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search Number"></div>
        <div>
            <button class="zx-btn blue">Filter</button>
            <a class="zx-btn gray" href="{{ route('unassign.index') }}">Reset</a>
        </div>
    </form>
</div>

<div class="panel">
    <div class="head">Allocated Blocks</div>
    @if ($blocks->isEmpty())
        <div class="zx-empty">No numbers are currently assigned.</div>
    @else
        <table>
            <tr><th>Agent</th><th>Range</th><th class="num">Numbers</th><th></th><th></th></tr>
            @foreach ($blocks as $row)
                <tr>
                    <td><span class="badge">{{ $row->agent_name }}</span></td>
                    <td>{{ $row->range_name }}</td>
                    <td class="num">{{ number_format($row->numbers) }}</td>
                    <td class="blk-links">
                        <a href="{{ route('unassign.index', ['agent_id' => $row->agent_id]) }}">Filter this agent</a>
                        <a href="{{ route('unassign.index', ['range_id' => $row->range_id]) }}">Filter this range</a>
                        <a href="{{ route('unassign.index', ['agent_id' => $row->agent_id, 'range_id' => $row->range_id]) }}">View numbers list</a>
                    </td>
                    <td>
                        <form action="{{ route('unassign.block') }}" method="POST" style="display:inline"
                              onsubmit="return confirm('Release all {{ $row->numbers }} number(s) of {{ $row->agent_name }} in {{ $row->range_name }}?')">
                            @csrf
                            <input type="hidden" name="agent_id" value="{{ $row->agent_id }}">
                            <input type="hidden" name="range_id" value="{{ $row->range_id }}">
                            <button class="zx-btn red" title="Release all numbers in this block">Unassign Block</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</div>

@if ($numbers)
    <form action="{{ route('unassign.store') }}" method="POST"
          onsubmit="return confirm('Release the selected numbers?')">
        @csrf
        <div class="panel">
            <div class="head">
                <span>Numbers ({{ number_format($numbers->total()) }})</span>
                <button class="zx-btn red">Unassign selected</button>
            </div>
            <table>
                <tr>
                    <th style="width:28px"><input type="checkbox" onclick="zxToggleAll(this)"></th>
                    <th>Number</th><th>Range</th><th>Agent</th><th>Term</th><th>Status</th><th>Allocated</th>
                </tr>
                @foreach ($numbers as $number)
                    <tr>
                        <td><input type="checkbox" name="msisdns[]" value="{{ $number->msisdn }}"></td>
                        <td class="num">{{ $number->msisdn }}</td>
                        <td>{{ $number->range?->name ?? '-' }}</td>
                        <td>{{ $number->agent?->username ?? '-' }}</td>
                        <td>{{ $number->payment_term ?? '-' }}</td>
                        <td><span class="badge {{ $number->status }}">{{ $number->status }}</span></td>
                        <td class="num">{{ $number->allocated_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    </tr>
                @endforeach
            </table>
            <div style="padding:12px 14px">{{ $numbers->links() }}</div>
        </div>
    </form>
    <script>
        function zxToggleAll(box) {
            box.closest('table').querySelectorAll('input[name="msisdns[]"]')
                .forEach(cb => { cb.checked = box.checked; });
        }
    </script>
@endif
@endsection
