@extends('layouts.zenix')

@section('title', 'Allocate Numbers')

@push('styles')
    <style>
        .alloc-grid { display: grid; grid-template-columns: 2fr 3fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .alloc-grid { grid-template-columns: 1fr; } }
        .af label.f { display: block; font-weight: 700; margin: 14px 0 6px; }
        .af label.f:first-child { margin-top: 0; }
        .af .req { color: #d9534f; }
        .af .hintA { color: var(--ink-3); font-size: 12px; margin: 5px 0 0; }
        .af .radios label { font-weight: 600; margin-right: 16px; }
        .af .days { display: flex; align-items: stretch; max-width: 180px; }
        .af .days input { border-radius: 3px 0 0 3px; }
        .af .days span { border: 1px solid var(--line); border-left: none; border-radius: 0 3px 3px 0;
            background: var(--surface-2); padding: 7px 12px; font-weight: 700; }
        .af .foot { background: var(--surface-2); border: 1px solid var(--line); border-radius: 3px;
            margin-top: 18px; padding: 14px 16px; display: flex; gap: 8px; }
        .agent-chip { background: var(--brand-soft); color: var(--brand); border-radius: 3px; padding: 3px 10px;
            font-size: 12px; font-weight: 700; }
    </style>
@endpush

@section('content')
<div class="alloc-grid">
    <div class="panel">
        <div class="head"><span><x-icon name="download" size="16" style="vertical-align:-3px" /> Allocate to Agent</span></div>
        <div class="body af">
            <form action="{{ route('allocate.store') }}" method="POST" class="zx-form" id="alloc-form">
                @csrf
                <label class="f">Agent Account <span class="req">*</span></label>
                <select name="agent_id" required>
                    <option value="">-- choose agent --</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}" @selected(old('agent_id') == $agent->id)>{{ $agent->username }}</option>
                    @endforeach
                </select>

                <label class="f">Range <span class="req">*</span></label>
                <select name="range_id" id="range-sel" required onchange="zxFree()">
                    <option value="">-- choose range --</option>
                    @foreach ($ranges as $range)
                        <option value="{{ $range->id }}" data-free="{{ $freeCounts[$range->id] ?? 0 }}"
                                @selected(old('range_id') == $range->id)>{{ $range->name }}</option>
                    @endforeach
                </select>

                <label class="f">Available Free Numbers</label>
                <input type="text" id="free-box" value="0 free number(s)" disabled style="background:var(--surface-2)">

                <label class="f">How to allocate</label>
                <span class="radios">
                    <label><input type="radio" name="mode" value="count" checked onchange="zxMode()"> By Count</label>
                    <label><input type="radio" name="mode" value="all" onchange="zxMode()"> All Free Numbers</label>
                    <label><input type="radio" name="mode" value="manual" onchange="zxMode()"> Manual Paste</label>
                </span>

                <div id="mode-count">
                    <label class="f">How many</label>
                    <input type="number" name="count" value="{{ old('count', 10) }}" min="1" max="100000" style="max-width:180px">
                </div>

                <div id="mode-manual" style="display:none">
                    <label class="f">Numbers to allocate</label>
                    <textarea name="msisdns" rows="6" placeholder="One MSISDN per line">{{ old('msisdns') }}</textarea>
                    <p class="hintA">Only free numbers of the chosen range are allocated; the rest are skipped.</p>
                </div>

                <label class="f">Payment Term</label>
                <select name="payment_term">
                    @foreach ($terms as $term)
                        <option value="{{ $term }}" @selected(old('payment_term', '7/7') === $term)>{{ $term }}{{ $term === '7/7' ? ' (Default Term)' : '' }}</option>
                    @endforeach
                </select>

                <label class="f">Agent Payout</label>
                <input type="number" step="0.0001" min="0" name="agent_payout" value="{{ old('agent_payout') }}"
                       placeholder="leave blank to use the term's rate">

                <label class="f">Auto Un-allocate</label>
                <span class="days">
                    <input type="number" name="auto_days" value="{{ old('auto_days') }}" min="1" max="365" placeholder="e.g. 7">
                    <span>Days</span>
                </span>
                <p class="hintA">(Optional) Enter duration in days after which numbers will auto-unallocate from this
                    agent back to free pool. Leave blank for permanent allocation.</p>

                <div class="foot">
                    <button class="zx-btn blue"><x-icon name="check" size="16" /> Allocate Numbers</button>
                    <a href="{{ route('numbers.index') }}" class="zx-btn gray">View Allocated</a>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="head"><span><x-icon name="download" size="16" style="vertical-align:-3px" /> Recent Allocated Number Files</span></div>
        @if ($recent->isEmpty())
            <div class="zx-empty">No allocations yet.</div>
        @else
            <table>
                <tr><th>Date / Time</th><th>Range</th><th>Agent</th><th class="num">Count</th><th>Download</th></tr>
                @foreach ($recent as $row)
                    <tr>
                        <td>{{ $row->allocated_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $row->range?->name }}</td>
                        <td><span class="agent-chip">{{ $row->agent?->username }}</span></td>
                        <td class="num">{{ number_format($row->given) }}</td>
                        <td><a href="{{ route('allocate.download', $row) }}" class="zx-btn green"><x-icon name="download" size="16" /> .txt File</a></td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>

<script>
    function zxFree() {
        const sel = document.getElementById('range-sel');
        const free = sel.selectedOptions[0]?.dataset.free ?? 0;
        document.getElementById('free-box').value = free + ' free number(s)';
    }
    function zxMode() {
        const mode = document.querySelector('input[name=mode]:checked').value;
        document.getElementById('mode-count').style.display = mode === 'count' ? '' : 'none';
        document.getElementById('mode-manual').style.display = mode === 'manual' ? '' : 'none';
    }
    zxFree();
</script>
@endsection
