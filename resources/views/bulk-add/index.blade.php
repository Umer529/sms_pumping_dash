@extends('layouts.zenix')

@section('title', 'Bulk Add')

@push('styles')
    @include('panel._styles')
    <style>
        .ba-grid { display: grid; grid-template-columns: 380px 1fr; gap: 22px; align-items: start; }
        @media (max-width: 1100px) { .ba-grid { grid-template-columns: 1fr; } }
        .ba .cap { display: block; font-size: 11px; letter-spacing: .1em; text-transform: uppercase;
            color: var(--ink-3); font-weight: 600; margin: 16px 0 8px; }
        .ba > .cap:first-of-type { margin-top: 0; }
        .ba-sel > span:last-child { white-space: nowrap; }
        .ba-tabs { display: flex; gap: 6px; margin: 16px 0 4px; }
        .ba-tabs button { border: 1px solid var(--line); background: var(--surface); color: var(--ink-2);
            border-radius: 6px; padding: 5px 12px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .ba-tabs button.on { background: var(--brand-fill); border-color: var(--brand-fill); color: #fff; }
        .ba-list { border: 1px solid var(--line); border-radius: 8px; max-height: 260px; overflow-y: auto; margin-top: 8px; }
        .ba-list label { display: flex; align-items: center; gap: 8px; padding: 8px 12px; font-size: 13px;
            border-bottom: 1px solid var(--line); cursor: pointer; }
        .ba-list label:last-child { border-bottom: none; }
        .ba-list label[hidden] { display: none; }
        .ba-list .nm { flex: 1; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ba-list .meta { color: var(--ink-3); font-size: 11px; font-family: var(--mono); white-space: nowrap; }
        .ba-sel { display: flex; justify-content: space-between; align-items: center; gap: 8px;
            font-size: 12px; color: var(--ink-3); margin-top: 8px; }
        .ba-sel button { border: 1px solid var(--line); background: var(--surface); color: var(--ink-2);
            border-radius: 6px; padding: 3px 10px; font-size: 12px; cursor: pointer; }
        .ba-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .ba-check { display: flex; align-items: center; gap: 8px; margin: 16px 0; font-size: 13px; font-weight: 600; }
        .ba-empty { padding: 14px; color: var(--ink-3); font-size: 13px; }
    </style>
@endpush

@section('content')
<div class="ba-grid">
    <div class="panel">
        <div class="head">New Bulk Add</div>
        <div class="body">
            <form method="POST" action="{{ route('bulk-add.store') }}" class="zx-form ba" id="baForm">
                @csrf
                <input type="hidden" name="mode" id="baMode" value="{{ old('mode', 'ranges') }}">

                <label class="cap" for="baClient">Client</label>
                <select name="client_id" id="baClient" required>
                    <option value="">Choose a client…</option>
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" @selected((int) old('client_id') === $c->id)>{{ $c->username }}</option>
                    @endforeach
                </select>
                @if ($clients->isEmpty())
                    <p class="hint">You have no clients yet. Create one first, then come back.</p>
                @endif

                <div class="ba-tabs">
                    <button type="button" data-mode="ranges">Pick ranges</button>
                    <button type="button" data-mode="prefix">Prefix</button>
                </div>

                <div id="baRanges">
                    <span class="cap">Ranges</span>
                    <input type="search" id="baFilter" placeholder="filter ranges…">
                    <div class="ba-list">
                        @forelse ($ranges as $r)
                            <label data-name="{{ strtolower($r->name . ' ' . $r->prefix) }}">
                                <input type="checkbox" name="range_ids[]" value="{{ $r->id }}" data-free="{{ $r->free }}"
                                       @checked(in_array($r->id, array_map('intval', (array) old('range_ids', [])), true))>
                                <span class="nm">{{ $r->name }}</span>
                                <span class="meta">{{ number_format($r->free) }} free &middot; $&nbsp;{{ rtrim(rtrim(number_format((float) $r->rate, 4), '0'), '.') }}</span>
                            </label>
                        @empty
                            <div class="ba-empty">No numbers of yours are free for a client. Take numbers from SMS Ranges first.</div>
                        @endforelse
                    </div>
                    <div class="ba-sel">
                        <span id="baSum">0 selected &middot; 0 of your numbers free across selection</span>
                        <span><button type="button" id="baAll">All ({{ $ranges->count() }})</button> <button type="button" id="baClear">Clear</button></span>
                    </div>
                </div>

                <div id="baPrefix">
                    <label class="cap" for="baPrefixIn">Prefix</label>
                    <input type="text" name="prefix" id="baPrefixIn" value="{{ old('prefix') }}" inputmode="numeric" placeholder="e.g. 4474">
                    <p class="hint">Every range with a free number of yours starting with these digits.</p>
                </div>

                <div class="ba-row">
                    <div>
                        <label class="cap" for="baCount">Count per range</label>
                        <input type="number" name="count" id="baCount" min="1" max="10000" value="{{ old('count', 100) }}" required>
                    </div>
                    <div>
                        <label class="cap" for="baRate">Client rate</label>
                        <input type="number" name="client_rate" id="baRate" min="0" step="0.0001" value="{{ old('client_rate') }}" placeholder="0.01">
                    </div>
                </div>

                <label class="cap" for="baTerm">Client payout term</label>
                <select name="payment_term" id="baTerm">
                    @foreach ($terms as $t)
                        <option value="{{ $t }}" @selected(old('payment_term', '7/1') === $t)>{{ $t }}</option>
                    @endforeach
                </select>

                <label class="ba-check"><input type="checkbox" name="random" value="1" @checked(old('random'))> Sort randomly</label>

                <button class="zx-btn blue" style="width:100%;justify-content:center">Add numbers</button>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="head">History <span style="font-weight:500;letter-spacing:0;text-transform:none;color:var(--ink-3)">{{ number_format($history->total()) }} total</span></div>
        <div class="pn-tools">
            <form onsubmit="return false">
                <label for="baFmt">Download format:</label>
                <select id="baFmt">
                    @foreach ($formats as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <form method="GET">
                <label for="pp">Show Records:</label>
                <select id="pp" name="per_page" onchange="this.form.submit()">
                    @foreach ([10, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div style="overflow-x:auto">
            <table>
                <tr>
                    <th>Date</th><th>Client</th><th>Ranges</th><th class="num">Rate</th>
                    <th class="num">Given</th><th>Status</th><th></th>
                </tr>
                @forelse ($history as $b)
                    <tr>
                        <td class="pn-mono" style="white-space:nowrap;font-size:12px">{{ $b->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td style="font-weight:600">{{ $b->client?->username ?? '-' }}</td>
                        <td>{{ $b->range_names }}</td>
                        <td class="num">{{ $b->client_rate !== null ? rtrim(rtrim((string) $b->client_rate, '0'), '.') : '-' }}<br><span style="color:var(--ink-3);font-size:11px">{{ $b->payment_term }}</span></td>
                        <td class="num">{{ number_format($b->given) }}&nbsp;/&nbsp;{{ number_format($b->requested) }}</td>
                        <td><span class="badge {{ $b->given >= $b->requested ? 'complete' : 'pending' }}">{{ $b->given >= $b->requested ? 'DONE' : 'PARTIAL' }}</span></td>
                        <td style="text-align:right">
                            <a class="zx-btn gray ba-dl" style="padding:6px 12px" href="{{ route('bulk-add.download', $b) }}">
                                <x-icon name="arrow_down" size="15" /> TXT</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="zx-empty" style="text-align:center">No bulk adds yet.</td></tr>
                @endforelse
            </table>
        </div>
        <div class="pn-foot">
            <span>Showing {{ $history->firstItem() ?? 0 }} to {{ $history->lastItem() ?? 0 }} of {{ $history->total() }} entries</span>
            <span>{{ $history->links() }}</span>
        </div>
    </div>
</div>

<script>
(() => {
    const mode = document.getElementById('baMode');
    const boxes = [...document.querySelectorAll('#baRanges input[type=checkbox]')];
    const show = m => {
        mode.value = m;
        document.querySelectorAll('.ba-tabs button').forEach(b => b.classList.toggle('on', b.dataset.mode === m));
        document.getElementById('baRanges').hidden = m !== 'ranges';
        document.getElementById('baPrefix').hidden = m !== 'prefix';
    };
    const sum = () => {
        const on = boxes.filter(b => b.checked);
        const free = on.reduce((n, b) => n + Number(b.dataset.free), 0);
        document.getElementById('baSum').textContent = `${on.length} selected · ${free.toLocaleString()} of your numbers free across selection`;
    };
    document.querySelectorAll('.ba-tabs button').forEach(b => b.addEventListener('click', () => show(b.dataset.mode)));
    boxes.forEach(b => b.addEventListener('change', sum));
    document.getElementById('baAll').addEventListener('click', () => {
        boxes.forEach(b => { if (!b.closest('label').hidden) b.checked = true; }); sum();
    });
    document.getElementById('baClear').addEventListener('click', () => { boxes.forEach(b => b.checked = false); sum(); });
    document.getElementById('baFilter').addEventListener('input', e => {
        const q = e.target.value.toLowerCase();
        boxes.forEach(b => b.closest('label').hidden = !b.closest('label').dataset.name.includes(q));
    });
    // Each download link carries the format picked above it.
    document.querySelectorAll('.ba-dl').forEach(a => a.addEventListener('click', () => {
        const u = new URL(a.href); u.searchParams.set('format', document.getElementById('baFmt').value); a.href = u;
    }));
    show(mode.value); sum();
})();
</script>
@endsection
