@extends('layouts.zenix')

@section('title', 'Number Pool')

@push('styles')
    <style>
        .pool-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .pool-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
<div class="pool-grid">
    <div class="panel">
        <div class="head">Add Numbers to Pool</div>
        <div class="body">
            <form action="{{ route('admin.pool.store') }}" method="POST" class="zx-form">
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
                        <textarea name="numbers" rows="12" placeholder="Paste numbers, ranges, or CSV data..." required>{{ old('numbers') }}</textarea>
                        <small style="color:#888;display:block;margin-top:4px">
                            One MSISDN per line &middot; Range: 300123450000-300123450999 &middot;
                            Prefix+Count: 300123450000:1000 &middot; CSV (comma separated)
                        </small>
                    </span></div>
                <button class="zx-btn green">Import Numbers</button>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="head">Pool Per Range
            <span class="actions"><a href="{{ route('admin.ranges.create') }}" class="zx-btn green">Add Range</a></span>
        </div>
        @if ($ranges->isEmpty())
            <div class="zx-empty">No ranges defined yet.</div>
        @else
            <table>
                <tr><th>Range</th><th>Prefix</th><th class="num">Total</th><th class="num">Free</th><th class="num">Assigned</th><th class="num">Test</th></tr>
                @foreach ($ranges as $range)
                    @php $c = $counts[$range->id] ?? null; @endphp
                    <tr>
                        <td>{{ $range->name }}</td>
                        <td>{{ $range->country_code }}-{{ $range->prefix }}</td>
                        <td class="num">{{ number_format($c->total ?? 0) }}</td>
                        <td class="num" style="color:#3f9c35;font-weight:600">{{ number_format($c->free ?? 0) }}</td>
                        <td class="num">{{ number_format($c->assigned ?? 0) }}</td>
                        <td class="num">{{ number_format($c->test ?? 0) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>
@endsection
