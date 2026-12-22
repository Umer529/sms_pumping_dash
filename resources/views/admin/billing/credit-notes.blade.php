@extends('layouts.zenix')

@section('title', 'Credit Notes')

@push('styles')
    @include('admin.sms._tools_style')
    <style>
        .cn-for { font-weight: 600; }
        .cn-sub { color: var(--ink-3); font-size: 11px; min-width: 170px; overflow-wrap: anywhere; }
        .role-chip { background: var(--brand-soft); color: var(--brand); font-size: 11px; font-weight: 600;
            padding: 2px 9px; border-radius: 999px; white-space: nowrap; }
    </style>
@endpush

@section('content')
<p class="info-lead">Credit notes are generated for all delivered SMS traffic. Generating a credit note
automatically credits the amount to the user's balance. When the payment is made, clicking
<strong>Complete</strong> marks it Paid and settles the balance.</p>

<div class="panel">
    <div class="body">
        <form method="GET" class="zx-form rep-filter">
            <input type="text" name="from" value="{{ $from }}" placeholder="From">
            <input type="text" name="to" value="{{ $to }}" placeholder="To">
            <select name="role">
                <option value="">All Roles</option>
                <option value="agent" @selected(request('role') === 'agent')>Agent</option>
                <option value="manager" @selected(request('role') === 'manager')>Manager</option>
            </select>
            <select name="user_id">
                <option value="">All Accounts</option>
                @foreach ($accounts as $acct)
                    <option value="{{ $acct->id }}" @selected((int) request('user_id') === $acct->id)>{{ $acct->username }} ({{ $acct->role }})</option>
                @endforeach
            </select>
            <select name="term">
                <option value="">All Terms</option>
                @foreach ($terms as $t)
                    <option value="{{ $t }}" @selected(request('term') === $t)>{{ $t }}</option>
                @endforeach
            </select>
            <select name="status">
                <option value="">All Status</option>
                @foreach (['pending' => 'Pending', 'requested' => 'Requested', 'paid' => 'Paid'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <button class="zx-btn blue">Show Report</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="head">Credit Notes
        <span class="actions">
            <button type="button" class="zx-btn green" form="cn-generate"
                    onclick="return confirm('Generate credit notes for every closed billing cycle? This credits each account\'s balance.')">
                Generate Credit Notes</button>
        </span>
    </div>
    <form id="cn-generate" method="POST" action="{{ route('admin.credit-notes.generate') }}">@csrf</form>
    @include('admin.sms._tools', ['csv' => request()->fullUrlWithQuery(['per_page' => 500])])
    @if ($notes->isEmpty())
        <div class="zx-empty">No credit notes in this period. Use <strong>Generate Credit Notes</strong> to bill
            the delivered traffic of every closed cycle.</div>
    @else
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Date</th><th>Account</th><th>Role</th><th>For</th><th>Term</th><th>Currency</th>
                    <th class="num">SMS</th><th class="num">Payout</th><th>Due Date</th><th>Status</th><th>Action</th>
                </tr>
                @foreach ($notes as $note)
                    <tr>
                        <td style="white-space:nowrap">{{ $note->generated_at?->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $note->user?->username ?? '-' }}</td>
                        <td><span class="role-chip">{{ ucfirst($note->role) }}</span></td>
                        <td>
                            <div class="cn-for">{{ $note->reference() }}</div>
                            <div class="cn-sub">{{ $note->filename }} &middot;
                                {{ $note->period_start?->format('Y-m-d') }} &rarr; {{ $note->period_end?->format('Y-m-d') }}</div>
                        </td>
                        <td>{{ $note->payment_term }}</td>
                        <td>{{ $note->currency }}</td>
                        <td class="num">{{ number_format($note->sms_count) }}</td>
                        <td class="num">$&nbsp;{{ number_format((float) $note->amount, 2) }}</td>
                        <td style="white-space:nowrap">{{ $note->due_date?->format('Y-m-d') }}</td>
                        <td><span class="badge {{ $note->status }}">{{ ucfirst($note->status) }}</span></td>
                        <td style="white-space:nowrap">
                            @if ($note->status !== 'paid')
                                <form method="POST" action="{{ route('admin.credit-notes.complete', $note) }}" style="display:inline"
                                      onsubmit="return confirm('Mark {{ $note->reference() }} paid? This settles ${{ number_format((float) $note->amount, 2) }} against the balance.')">
                                    @csrf
                                    <button class="zx-btn green">Complete</button>
                                </form>
                                <form method="POST" action="{{ route('admin.credit-notes.destroy', $note) }}" style="display:inline"
                                      onsubmit="return confirm('Delete {{ $note->reference() }}? The credit it granted is reversed.')">
                                    @csrf @method('DELETE')
                                    <button class="zx-btn red" title="Delete" aria-label="Delete"><x-icon name="delete" size="16" /></button>
                                </form>
                            @else
                                <span style="color:var(--ink-3)">settled</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="tot-row">
                    <td>Total SMS<br>{{ number_format($totalSms) }}</td>
                    <td colspan="6"></td>
                    <td colspan="4" style="padding:0">
                        <table style="margin:0;width:100%">
                            <tr><td>Currency</td><td class="num">Payout</td></tr>
                            @foreach (['USD' => '$', 'EUR' => '&euro;', 'GBP' => '&pound;'] as $cur => $sym)
                                <tr>
                                    <td>{{ $cur }}</td>
                                    <td class="num">{!! $sym !!}&nbsp;{{ number_format((float) ($totals[$cur]->amount ?? 0), 2) }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </div>
        <div class="zx-empty">Showing {{ $notes->firstItem() }} to {{ $notes->lastItem() }} of {{ $notes->total() }} entries</div>
    @endif
    {{ $notes->links() }}
</div>
@endsection
