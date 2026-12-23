@extends('layouts.zenix')

@section('title', 'Credit Notes')

@push('styles')
    @include('panel._styles')
@endpush

@section('content')
<p class="info-lead">One note per payment period. A note is <strong>pending</strong> until it falls due, then it can be
requested from <a href="{{ route('payouts.index') }}" style="color:var(--brand)">Payment Requests</a>.</p>

<div class="panel">
    <div class="head">Credit notes</div>
    @include('partials.export-btns', ['name' => 'credit-notes'])
    <table>
        <tr><th>Period</th><th>Term</th><th class="num">SMS</th><th class="num">Amount</th><th>Due</th><th>Status</th></tr>
        @forelse ($notes as $n)
            <tr>
                <td class="pn-mono">{{ $n->period_start?->format('Y-m-d') }} &rarr; {{ $n->period_end?->format('Y-m-d') }}</td>
                <td>{{ $n->payment_term }}</td>
                <td class="num">{{ number_format($n->sms_count) }}</td>
                <td class="num">{{ $n->currency }}&nbsp;{{ number_format((float) $n->amount, 2) }}</td>
                <td class="pn-mono">{{ $n->due_date?->format('Y-m-d') }}</td>
                <td><span class="badge {{ in_array($n->status, ['paid', 'complete'], true) ? 'enabled' : 'mode' }}">{{ strtoupper($n->status) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6" class="zx-empty" style="text-align:center;padding:40px">No credit notes yet. They are generated nightly from your traffic.</td></tr>
        @endforelse
    </table>
    <div class="pn-foot">
        <span>Showing {{ $notes->firstItem() ?? 0 }} to {{ $notes->lastItem() ?? 0 }} of {{ $notes->total() }} entries</span>
        <span>{{ $notes->links() }}</span>
    </div>
</div>
@endsection
