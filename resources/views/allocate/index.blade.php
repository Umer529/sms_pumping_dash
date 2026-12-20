@extends('layouts.zenix')

@section('title', 'Allocate Numbers')

@push('styles')
    <style>
        .alloc-grid { display: grid; grid-template-columns: 2fr 3fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .alloc-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
<div class="alloc-grid">
    <div class="panel">
        <div class="head">Allocate Numbers</div>
        <div class="body">
            <form action="{{ route('allocate.store') }}" method="POST" class="zx-form">
                @csrf
                <div class="row2"><label>Range</label>
                    <select name="range_id" required>
                        <option value="">Choose a range...</option>
                        @foreach ($ranges as $range)
                            <option value="{{ $range->id }}" {{ old('range_id') == $range->id ? 'selected' : '' }}>
                                {{ $range->country_code }}-{{ $range->prefix }} ({{ $range->name }}) — SD {{ $range->daily_limit }} / SW {{ $range->weekly_limit }}
                            </option>
                        @endforeach
                    </select></div>
                <div class="row2"><label>Allocate to</label>
                    <select name="agent_id">
                        <option value="">Myself ({{ auth()->user()->username }})</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" {{ old('agent_id') == $agent->id ? 'selected' : '' }}>
                                {{ $agent->username }}
                            </option>
                        @endforeach
                    </select></div>
                <div class="row2"><label>Count</label>
                    <span>
                        <input type="number" name="count" value="{{ old('count', 1) }}" min="1" max="1000" required>
                        <small style="color:#888">Max 1,000 per request</small>
                    </span></div>
                <button class="zx-btn green">Allocate</button>
            </form>
            <ul style="margin:14px 0 0;padding-left:18px;font-size:12px;color:#666;line-height:1.8">
                <li>Numbers are assigned instantly up to the range daily limits.</li>
                <li>Weekly limits apply globally across all ranges.</li>
                <li>If not enough numbers are free, a partial allocation is recorded.</li>
            </ul>
        </div>
    </div>

    <div class="panel">
        <div class="head">Recent Allocations</div>
        @if ($recent->isEmpty())
            <div class="zx-empty">No allocations yet.</div>
        @else
            <table>
                <tr><th>Date</th><th>Range</th><th>Agent</th><th class="num">Numbers</th></tr>
                @foreach ($recent as $row)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($row->allocated_at)->format('Y-m-d H:i') }}</td>
                        <td>{{ $row->range_name }}</td>
                        <td><span class="badge" style="background:#333">{{ $row->agent_name }}</span></td>
                        <td class="num">{{ number_format($row->given) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>
@endsection
