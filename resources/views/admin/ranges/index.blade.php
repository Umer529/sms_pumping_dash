@extends('layouts.zenix')

@section('title', 'Number Range')

@section('content')
<div class="panel">
    <div class="head">All SMS Ranges / Terminations
        @can('create', App\Models\NumberRange::class)
            <span class="actions"><a href="{{ route('admin.ranges.create') }}" class="zx-btn green">Add Range</a></span>
        @endcan
    </div>
    @if ($ranges->isEmpty())
        <div class="zx-empty">No ranges yet.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Range</th><th>Country</th><th>Operator</th><th>Prefix</th>
                    <th class="num">1/1</th><th class="num">7/1</th><th class="num">7/7</th>
                    <th class="num">15/15</th><th class="num">15/30</th><th class="num">30/15</th>
                    <th class="num">30/30</th><th class="num">30/45</th><th class="num">30/60</th>
                    <th class="num">SD</th><th class="num">SW</th>
                    <th class="num">Numbers</th><th>Action</th>
                </tr>
                @foreach ($ranges as $range)
                    <tr>
                        <td>{{ $range->name }}</td>
                        <td>{{ $range->country_code }}</td>
                        <td>{{ $range->operator }}</td>
                        <td>{{ $range->prefix }}</td>
                        <td class="num">{{ $range->rate_1_1 }}</td>
                        <td class="num">{{ $range->rate_7_1 }}</td>
                        <td class="num">{{ $range->rate_7_7 }}</td>
                        <td class="num">{{ $range->rate_15_15 }}</td>
                        <td class="num">{{ $range->rate_15_30 }}</td>
                        <td class="num">{{ $range->rate_30_15 }}</td>
                        <td class="num">{{ $range->rate_30_30 }}</td>
                        <td class="num">{{ $range->rate_30_45 }}</td>
                        <td class="num">{{ $range->rate_30_60 }}</td>
                        <td class="num">{{ $range->daily_limit }}</td>
                        <td class="num">{{ $range->weekly_limit }}</td>
                        <td class="num">{{ number_format($range->numbers_count ?? $range->numbers()->count()) }}</td>
                        <td>
                            @can('update', $range)
                                <a href="{{ route('admin.ranges.edit', $range) }}" class="zx-btn blue">Edit</a>
                            @endcan
                            @can('delete', $range)
                                <form action="{{ route('admin.ranges.destroy', $range) }}" method="POST" class="inline-form" onsubmit="return confirm('Delete this range?')" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="zx-btn red">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</div>
@endsection
