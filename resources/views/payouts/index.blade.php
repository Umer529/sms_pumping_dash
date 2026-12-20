@extends('layouts.zenix')

@section('title', 'Request Payout')

@push('styles')
<style>
    .badge.pending { background: #777; }
    .badge.approved { background: #2a7cc3; }
    .badge.paid { background: #3f9c35; }
    .badge.rejected { background: #d9534f; }
</style>
@endpush

@section('content')
<p class="info-lead"><strong>Request Payout</strong> &mdash; ask to be paid what your numbers have earned. The request
goes to the admin, who approves it and then confirms the payment.</p>

<div class="panel">
    <div class="head">Your Balance</div>
    <div class="body">
        <p style="margin:0;color:#444">
            Available: <strong>{{ $currency }} {{ number_format($balance, 2) }}</strong> &middot;
            Not yet invoiced: <strong>{{ $currency }} {{ number_format((float) $pendingNotes, 2) }}</strong> &middot;
            Minimum request: <strong>{{ $currency }} {{ number_format($minPayout, 2) }}</strong>
        </p>
    </div>
</div>

<div class="panel">
    <div class="head">New Request</div>
    <div class="body">
        @if ($open)
            <p style="margin:0;color:#444">You have a <strong>{{ $open->status }}</strong> request for
                <strong>{{ $open->currency }} {{ number_format((float) $open->amount, 2) }}</strong>
                awaiting a decision. You can send a new one once it is settled.</p>
        @elseif ($balance < $minPayout)
            <p style="margin:0;color:#444">Your balance is below the minimum of
                <strong>{{ $currency }} {{ number_format($minPayout, 2) }}</strong>.</p>
        @else
            <form method="POST" action="{{ route('payouts.store') }}" class="zx-form">
                @csrf
                <div class="row2"><label>Amount ({{ $currency }})</label>
                    <input type="number" step="0.01" name="amount" style="max-width:220px"
                           min="{{ $minPayout }}" max="{{ $balance }}"
                           value="{{ old('amount', number_format($balance, 2, '.', '')) }}" required></div>
                <div class="row2"><label>Pay me by</label>
                    <select name="mode" required style="max-width:260px">
                        @foreach ($modes as $value => $label)
                            <option value="{{ $value }}" @selected(old('mode') === $value)>{{ $label }}</option>
                        @endforeach
                    </select></div>
                <div class="row2"><label>Account details</label>
                    <span><input type="text" name="details" value="{{ old('details') }}"
                                 placeholder="Account number / wallet address / IBAN" required>
                    <small class="hint">Where the money should go. Shown to the admin only.</small></span></div>
                <div class="row2"><label>Remarks</label>
                    <input type="text" name="remarks" value="{{ old('remarks') }}" placeholder="Optional note"></div>
                <button class="zx-btn blue">Submit Request</button>
            </form>
        @endif
    </div>
</div>

<div class="panel">
    <div class="head">Your Requests</div>
    <table>
        <tr><th>Date</th><th>Amount</th><th>Mode</th><th>Details</th><th>Status</th><th>Paid</th><th>Action</th></tr>
        @forelse ($requests as $req)
            <tr>
                <td class="num">{{ $req->created_at?->format('Y-m-d H:i') }}</td>
                <td>{{ $req->currency }} {{ number_format((float) $req->amount, 2) }}</td>
                <td>{{ $modes[$req->mode] ?? $req->mode }}</td>
                <td>{{ $req->details }}</td>
                <td><span class="badge {{ $req->status }}">{{ $req->status }}</span></td>
                <td>{{ (float) $req->paid_amount > 0 ? $req->currency . ' ' . number_format((float) $req->paid_amount, 2) : '-' }}</td>
                <td>
                    @if ($req->status === 'pending')
                        <form method="POST" action="{{ route('payouts.destroy', $req) }}" style="display:inline"
                              onsubmit="return confirm('Withdraw this request?')">
                            @csrf @method('DELETE') <button class="zx-btn red">Withdraw</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="zx-empty">No payout requests yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection
