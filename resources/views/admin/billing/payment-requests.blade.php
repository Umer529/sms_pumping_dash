@extends('layouts.zenix')

@section('title', 'Payment Requests')

@push('styles')
    @include('admin.sms._tools_style')
    <style>
        .badge.pending { background: #777; }
        .badge.approved { background: #2a7cc3; }
        .badge.paid { background: #3f9c35; }
        .badge.rejected { background: #d9534f; }
        .pay-form input { width: 110px; }
    </style>
@endpush

@section('content')
<p class="info-lead">Approve, reject and confirm agent payment requests. Marking a request <strong>Paid</strong>
settles the credit notes behind it and credits the agent's balance.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <select name="user_id">
                <option value="">All Agents</option>
                @foreach ($agents as $a)
                    <option value="{{ $a->id }}" @selected((int) request('user_id') === $a->id)>{{ $a->username }}</option>
                @endforeach
            </select>
            <select name="status">
                <option value="">All Status</option>
                @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Rejected'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Payment Requests</div>
    <div class="show-records">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            @foreach ([10, 25, 50, 100, 500] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
    @if ($requests->isEmpty())
        <div class="zx-empty">No payment requests in this period. Agents raise these from their own panel.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Date</th><th>Agent</th><th>Currency</th><th class="num">Amount</th><th>Status</th>
                    <th>Payment Mode</th><th>Details</th><th class="num">Paid Amount</th>
                    <th>Remarks</th><th>Updated On</th><th>Action</th>
                </tr>
                @foreach ($requests as $req)
                    <tr>
                        <td style="white-space:nowrap">{{ $req->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $req->user?->username ?? '-' }}</td>
                        <td>{{ $req->currency }}</td>
                        <td class="num">$ {{ number_format((float) $req->amount, 2) }}</td>
                        <td><span class="badge {{ $req->status }}">{{ ucfirst($req->status) }}</span></td>
                        <td>{{ $req->mode }}</td>
                        <td>{{ $req->details ?: '-' }}</td>
                        <td class="num">$ {{ number_format((float) $req->paid_amount, 2) }}</td>
                        <td>{{ $req->remarks ?: '-' }}</td>
                        <td style="white-space:nowrap">{{ $req->paid_at?->format('Y-m-d H:i') ?? $req->updated_at?->format('Y-m-d H:i') }}</td>
                        <td style="white-space:nowrap">
                            @if (in_array($req->status, ['pending', 'approved'], true))
                                @if ($req->status === 'pending')
                                    <form method="POST" action="{{ route('admin.payment-requests.approve', $req) }}" style="display:inline">
                                        @csrf <button class="zx-btn blue">Approve</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.payment-requests.pay', $req) }}" class="pay-form" style="display:inline-flex;gap:4px"
                                      onsubmit="return confirm('Confirm this payout? It settles the agent\'s credit notes and debits the balance.')">
                                    @csrf
                                    <input type="number" step="0.01" min="0.01" name="paid_amount"
                                           value="{{ number_format((float) $req->amount, 2, '.', '') }}" required>
                                    <button class="zx-btn green">Paid</button>
                                </form>
                                <form method="POST" action="{{ route('admin.payment-requests.reject', $req) }}" style="display:inline"
                                      onsubmit="return confirm('Reject this request?')">
                                    @csrf <button class="zx-btn red">Reject</button>
                                </form>
                            @else
                                <span style="color:#8a9099">{{ $req->status === 'paid' ? 'settled' : 'closed' }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="zx-empty">Showing {{ $requests->firstItem() }} to {{ $requests->lastItem() }} of {{ $requests->total() }} entries</div>
    @endif
    {{ $requests->links() }}
</div>
@endsection
