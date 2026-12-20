@extends('layouts.zenix')

@section('title', 'REST API')

@php
    $user = auth()->user();
    $base = url('/api/v1');
    $earns = in_array($user->role, ['agent', 'manager'], true);
@endphp

@push('styles')
    <style>
        .api-key { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .api-key code { flex: 1; min-width: 260px; font-family: var(--mono); font-size: 14px; background: var(--surface-2);
            border: 1px solid var(--line); border-radius: 8px; padding: 10px 14px; letter-spacing: .04em; }
        .api-key form { margin: 0; }
        .api-doc h3 { font-size: 15px; margin: 26px 0 8px; display: flex; align-items: center; gap: 10px; }
        .api-doc h3:first-child { margin-top: 0; }
        .api-doc p { margin: 6px 0; color: var(--ink-2); font-size: 13px; line-height: 1.6; }
        .api-doc pre { background: #0f172a; color: #e2e8f0; border-radius: 10px; padding: 14px 16px; font-family: var(--mono);
            font-size: 12.5px; line-height: 1.55; overflow-x: auto; margin: 10px 0 0; }
        .api-doc code.i { font-family: var(--mono); font-size: 12px; background: var(--surface-2); border: 1px solid var(--line);
            border-radius: 5px; padding: 1px 6px; }
        .verb { font-family: var(--mono); font-size: 11px; font-weight: 700; background: #e7f6ec; color: #15803d;
            border-radius: 5px; padding: 2px 8px; }
        .api-doc table td:first-child { font-family: var(--mono); font-size: 12px; white-space: nowrap; }
    </style>
@endpush

@section('content')
<div class="panel">
    <div class="head">Your API Token</div>
    <div class="body">
        @if ($user->api_token)
            <div class="api-key">
                <code id="apiToken" data-token="{{ $user->api_token }}">{{ str_repeat('•', 20) . substr($user->api_token, -4) }}</code>
                <button type="button" class="zx-btn gray" onclick="apiReveal(this)">Show</button>
                <button type="button" class="zx-btn blue" onclick="apiCopy(this)">Copy</button>
                <form method="POST" action="{{ route('profile.token') }}"
                      onsubmit="return confirm('Regenerate the API token? Anything using the old one stops working.')">
                    @csrf
                    <button class="zx-btn orange">Regenerate</button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('profile.token') }}">
                @csrf
                <p style="margin:0 0 12px;color:var(--ink-2)">You have no API token yet.</p>
                <button class="zx-btn blue">Generate token</button>
            </form>
        @endif
        <p class="hint" style="margin:12px 0 0;color:var(--ink-3);font-size:12px">
            Treat it like a password: it reads all of your numbers and SMS. Send it only in the
            <code class="i">Authorization</code> header, never in a URL.</p>
    </div>
</div>

<div class="panel">
    <div class="head">Reference</div>
    <div class="body api-doc">
        <h3>Basics</h3>
        <p>Base URL <code class="i">{{ $base }}</code>. Every call is a <code class="i">GET</code> that returns JSON
            and sees only your own accounts — exactly what this panel shows you.</p>
        <pre>curl -H "Authorization: Bearer YOUR_TOKEN" {{ $base }}/me</pre>
        <table style="margin-top:12px">
            <tr><th>Status</th><th>Meaning</th></tr>
            <tr><td>200</td><td>OK</td></tr>
            <tr><td>401</td><td>Token missing, wrong, regenerated, or the account is disabled</td></tr>
            <tr><td>422</td><td>A parameter is invalid; the body names it</td></tr>
            <tr><td>429</td><td>More than 60 calls in a minute; wait and retry</td></tr>
        </table>

        <h3><span class="verb">GET</span> /me</h3>
        <p>Your account.</p>
        <pre>{"data": {"username": "{{ $user->username }}", "role": "{{ $user->role }}", "balance": 12.5}}</pre>

        <h3><span class="verb">GET</span> /numbers</h3>
        <p>Your numbers, 100 per page by default.</p>
        <table>
            <tr><th>Parameter</th><th>Description</th></tr>
            <tr><td>status</td><td><code class="i">assigned</code>, <code class="i">in_use</code> or <code class="i">test</code></td></tr>
            <tr><td>number</td><td>Numbers starting with these digits</td></tr>
            <tr><td>page, per_page</td><td>Paging; per_page up to 1000</td></tr>
        </table>
        <pre>{"data": [{"number": "447400000020", "range": "UK Vodafone", "country": "United Kingdom",
           "status": "assigned", "payment_term": "7/7", "allocated_at": "2026-12-19T10:00:00+00:00"{{ $user->role === 'client' ? '' : ', "client": "client1"' }}}],
 "meta": {"page": 1, "per_page": 100, "total": 52, "last_page": 1}}</pre>

        <h3><span class="verb">GET</span> /sms</h3>
        <p>SMS on your numbers, newest first.</p>
        <table>
            <tr><th>Parameter</th><th>Description</th></tr>
            <tr><td>from, to</td><td>Dates as <code class="i">YYYY-MM-DD</code> (UTC); both default to today; at most 31 days apart</td></tr>
            <tr><td>number</td><td>Numbers starting with these digits</td></tr>
            <tr><td>cli</td><td>Exact sender, any case (e.g. <code class="i">WhatsApp</code>)</td></tr>
            <tr><td>page, per_page</td><td>Paging; per_page up to 1000</td></tr>
        </table>
        <pre>curl -H "Authorization: Bearer YOUR_TOKEN" "{{ $base }}/sms?from={{ now()->subDays(6)->toDateString() }}&amp;to={{ now()->toDateString() }}&amp;cli=WhatsApp"

{"data": [{"id": 7424, "received_at": "2026-12-20T15:43:18+00:00", "number": "447400000020",
           "cli": "WhatsApp", "message": "Your code is 4242", "range": "UK Vodafone",
           "status": "delivered"{{ $earns ? ', "payout": 0.012, "currency": "USD"' : '' }}}],
 "meta": {"page": 1, "per_page": 100, "total": 1, "last_page": 1}}</pre>

        <h3><span class="verb">GET</span> /stats</h3>
        <p>Daily totals for a period (same <code class="i">from</code> / <code class="i">to</code> as above).</p>
        <pre>{"from": "2026-12-14", "to": "2026-12-20",
 "totals": {"sms": 338, "delivered": 301{{ $earns ? ', "earnings": 9.93' : '' }}},
 "days": [{"date": "2026-12-20", "sms": 52, "delivered": 47{{ $earns ? ', "earnings": 1.41' : '' }}}]}</pre>
    </div>
</div>

<script>
    function apiReveal(btn) {
        const c = document.getElementById('apiToken');
        const shown = btn.textContent === 'Hide';
        c.textContent = shown ? '•'.repeat(20) + c.dataset.token.slice(-4) : c.dataset.token;
        btn.textContent = shown ? 'Show' : 'Hide';
    }
    function apiCopy(btn) {
        navigator.clipboard.writeText(document.getElementById('apiToken').dataset.token)
            .then(() => { btn.textContent = 'Copied'; setTimeout(() => btn.textContent = 'Copy', 1200); });
    }
</script>
@endsection
