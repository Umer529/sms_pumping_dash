@extends('layouts.zenix')

@section('title', 'Number Pool')

@push('styles')
    <style>
        .pool-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: 18px; align-items: start; }
        .pool-grid .head .actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .pool-grid .per-range th, .pool-grid .per-range td { padding-left: 14px; padding-right: 14px; }
        @media (max-width: 1100px) { .pool-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
<div class="pool-grid">
    <div class="panel">
        <div class="head">Add Numbers to Pool</div>
        <div class="body">
            <form action="{{ route('admin.pool.store') }}" method="POST" class="zx-form" enctype="multipart/form-data">
                @csrf
                <div class="row2"><label>Range</label>
                    <select name="range_id" required>
                        <option value="">Choose a range...</option>
                        @foreach ($ranges as $range)
                            <option value="{{ $range->id }}" {{ old('range_id') == $range->id ? 'selected' : '' }}>
                                {{ $range->country_code }}-{{ $range->prefix }} ({{ $range->name }})
                            </option>
                        @endforeach
                    </select></div>
                <div class="row2"><label>Numbers</label>
                    <span>
                        <textarea name="numbers" rows="10" placeholder="Paste numbers, ranges, or CSV data...">{{ old('numbers') }}</textarea>
                        <small style="color:var(--ink-3);display:block;margin-top:4px">
                            One MSISDN per line &middot; Sequence: 300123450000-300123450999 &middot;
                            Prefix+Count: 300123450000:1000 &middot; CSV (comma separated)
                        </small>
                    </span></div>
                <div class="row2"><label>&hellip; or a file</label>
                    <span><input type="file" name="file" accept=".txt,.csv">
                    <small style="color:var(--ink-3);display:block;margin-top:4px">A .txt or .csv of the same shapes, up to 8&nbsp;MB.
                        A file wins over anything pasted above.</small></span></div>
                <div class="row2"><label>Agent payout</label>
                    <span><input type="number" step="0.0001" min="0" name="agent_payout"
                                 value="{{ old('agent_payout', '0') }}" style="max-width:220px">
                    <small style="color:var(--ink-3);display:block;margin-top:4px">Per-SMS payout stamped on these numbers.
                        Allocation can still override it.</small></span></div>
                <button class="zx-btn green">Add Numbers</button>
                <a class="zx-btn gray" href="{{ route('numbers.index') }}">View All Numbers</a>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="head">Pool Per Range
            <span class="actions">
                <form action="{{ route('admin.pool.test-numbers') }}" method="POST" style="display:inline">
                    @csrf <button class="zx-btn blue">Top up tests ({{ $testTarget }}/range)</button>
                </form>
                <a href="{{ route('admin.ranges.create') }}" class="zx-btn green">+ Add Range</a>
            </span>
        </div>
        @if ($ranges->isEmpty())
            <div class="zx-empty">No ranges defined yet.</div>
        @else
            <table class="per-range">
                <tr><th>Range</th><th>Prefix</th><th class="num">Total</th><th class="num">Free</th><th class="num">Assigned</th><th class="num">Test</th><th></th></tr>
                @foreach ($ranges as $range)
                    @php $c = $counts[$range->id] ?? null; @endphp
                    <tr>
                        <td><a href="{{ route('numbers.index', ['range_id' => $range->id]) }}">{{ $range->name }}</a></td>
                        <td style="white-space:nowrap">{{ $range->country_code }}-{{ $range->prefix }}</td>
                        <td class="num">{{ number_format($c->total ?? 0) }}</td>
                        <td class="num" style="color:var(--green);font-weight:600">{{ number_format($c->free ?? 0) }}</td>
                        <td class="num">{{ number_format($c->assigned ?? 0) }}</td>
                        <td class="num">
                            <a href="{{ route('numbers.index', ['range_id' => $range->id, 'status' => 'test']) }}">{{ number_format($c->test ?? 0) }}</a>
                        </td>
                        <td>
                            <form action="{{ route('admin.pool.re-pick', $range) }}" method="POST" style="display:inline">
                                @csrf <button class="zx-btn gray" title="Re-pick test numbers for this range" aria-label="Re-pick test numbers"><x-icon name="refresh" size="16" /></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>
@endsection
