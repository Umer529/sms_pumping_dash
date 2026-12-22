@extends('layouts.zenix')

@section('title', 'Request Numbers')

@section('content')
<p class="info-lead"><strong>Request Numbers</strong> &mdash; take numbers from a range straight into your account.
Each range has a ceiling per agent, and your whole account has a daily total across every range.</p>

<div class="panel">
    <div class="head">Your Limits Today</div>
    <div class="body">
        <p style="margin:0;color:var(--ink)">
            Allocated today: <strong>{{ number_format($allocatedToday) }}</strong>
            of <strong>{{ number_format($dailyCap) }}</strong> &mdash;
            <strong>{{ number_format(max(0, $dailyCap - $allocatedToday)) }}</strong> left.
            Default ceiling per range: <strong>{{ number_format($defaultCap) }}</strong>.
        </p>
    </div>
</div>

<div class="panel">
    <div class="head">Request</div>
    <div class="body">
        <form method="POST" action="{{ route('request-numbers.store') }}" class="zx-form">
            @csrf
            <div class="row2"><label>Range</label>
                <select name="range_id" required>
                    <option value="">-- Select a range --</option>
                    @foreach ($ranges as $range)
                        @php($cap = $range->max_per_agent > 0 ? $range->max_per_agent : $defaultCap)
                        @php($held = (int) ($heldPerRange[$range->id] ?? 0))
                        <option value="{{ $range->id }}" @selected(old('range_id') == $range->id)>
                            {{ $range->name }} ({{ number_format($freeCounts[$range->id] ?? 0) }} free) &mdash;
                            you hold {{ $held }} of {{ $cap }}
                        </option>
                    @endforeach
                </select></div>
            <div class="row2"><label>How many</label>
                <select name="count" required style="max-width:220px">
                    @foreach ($batchSizes as $size)
                        <option value="{{ $size }}" @selected(old('count') == $size)>{{ $size }}</option>
                    @endforeach
                </select></div>
            <button class="zx-btn blue">Request Numbers</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Your Recent Allocations</div>
    <table>
        <tr><th>When</th><th>Range</th><th>Requested</th><th>Given</th><th>Term</th><th>File</th></tr>
        @forelse ($recent as $allocation)
            <tr>
                <td class="num">{{ $allocation->allocated_at?->format('Y-m-d H:i') }}</td>
                <td>{{ $allocation->range?->name ?? '-' }}</td>
                <td>{{ number_format($allocation->requested) }}</td>
                <td>{{ number_format($allocation->given) }}</td>
                <td>{{ $allocation->payment_term ?? '-' }}</td>
                <td><a class="zx-btn gray" href="{{ route('allocate.download', $allocation) }}">Download</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="zx-empty">You have not requested any numbers yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection
