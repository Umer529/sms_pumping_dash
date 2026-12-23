@extends('layouts.zenix')

@section('title', 'Number Range')

@push('styles')
    <style>
        .rng-search { display: flex; gap: 10px; flex-wrap: wrap; }
        .rng-search input[name=q] { flex: 2; min-width: 240px; }
        .rng-search input[name=country] { flex: 1; min-width: 160px; }
        .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
            padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
        .show-records select { width: auto; }
        .rate-group th { border-bottom: 1px solid var(--line); }
        .used { color: var(--brand); font-weight: 700; }
    </style>
@endpush

@section('content')
<p class="info-lead">All number ranges / terminations. Add a new range, edit its payouts and limits, or delete it.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rng-search">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search range or prefix">
            <input type="text" name="country" value="{{ request('country') }}" placeholder="Country">
            <button class="zx-btn blue">Search</button>
            <a href="{{ route('admin.ranges.index') }}" class="zx-btn gray">Reset</a>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">All SMS Ranges / Terminations
        @can('create', App\Models\NumberRange::class)
            <span class="actions"><a href="{{ route('admin.ranges.create') }}" class="zx-btn green"><x-icon name="add" size="16" /> Add Range</a></span>
        @endcan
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
    @if ($ranges->isEmpty())
        <div class="zx-empty">No ranges yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr class="rate-group">
                    <th rowspan="2">Range</th><th rowspan="2">Country</th><th rowspan="2">Operator</th>
                    <th rowspan="2">Prefix</th><th rowspan="2">Test<br>Number</th><th rowspan="2">Currency</th>
                    <th colspan="9" style="border-bottom:1px solid var(--line)">Agent Payouts</th>
                    <th rowspan="2">Billing</th><th rowspan="2">Limits</th><th rowspan="2">Numbers</th>
                    <th rowspan="2">Memo</th><th rowspan="2">Action</th>
                </tr>
                <tr>
                    @foreach (array_keys(App\Models\NumberRange::TERMS) as $term)
                        <th>{{ $term }}</th>
                    @endforeach
                </tr>
                @foreach ($ranges as $range)
                    <tr>
                        <td style="font-weight:600">{{ $range->name }}</td>
                        <td>{{ $range->country_name }}</td>
                        <td>{{ $range->operator }}</td>
                        <td>{{ $range->prefix }}</td>
                        <td>{{ $range->test_number ?: '-' }}</td>
                        <td>{{ $range->currency }}</td>
                        @foreach (App\Models\NumberRange::TERMS as $col)
                            <td class="num">$&nbsp;{{ rtrim(rtrim(number_format((float) $range->$col, 4), '0'), '.') ?: '0' }}</td>
                        @endforeach
                        <td>{{ ucfirst($range->billing_cycle) }}</td>
                        <td style="white-space:nowrap">SD <strong>{{ $range->daily_limit }}</strong> / SW <strong>{{ $range->weekly_limit }}</strong></td>
                        <td style="white-space:nowrap"><span class="used">{{ number_format($range->numbers_count) }}</span>
                            <span style="color:var(--ink-3)">({{ number_format($range->used_count) }} used)</span></td>
                        <td>{{ $range->memo }}</td>
                        <td style="white-space:nowrap">
                            @can('update', $range)
                                <a href="{{ route('admin.ranges.edit', $range) }}" class="zx-btn orange" title="Edit"><x-icon name="edit" size="16" /></a>
                            @endcan
                            @can('delete', $range)
                                <form action="{{ route('admin.ranges.destroy', $range) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete this range?')">
                                    @csrf @method('DELETE')
                                    <button class="zx-btn red" title="Delete"><x-icon name="delete" size="16" style="vertical-align:-3px" /></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</div>

<div style="margin-top:8px">
    {{ $ranges->links() }}
</div>
@endsection
