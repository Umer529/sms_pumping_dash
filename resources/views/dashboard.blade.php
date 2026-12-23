@extends('layouts.zenix')

@section('title', 'Dashboard')

@push('styles')
<style>
    /* As on IMS: its own right-aligned row under the breadcrumb, above the cards. */
    .db-pill { width: fit-content; margin: -6px 0 20px auto; background: var(--surface); border: 1px solid var(--line);
        border-radius: 999px; padding: 6px 14px; font-family: var(--mono); font-size: 11px; letter-spacing: .12em;
        color: var(--ink-2); display: flex; align-items: center; gap: 8px; }
    .db-pill::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--brand);
        box-shadow: 0 0 0 3px var(--brand-soft); }

    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; margin-bottom: 22px; }
    .kpi { --tone: var(--brand); border-radius: var(--radius); background: var(--surface); color: var(--ink);
        border: 1px solid var(--line); border-top: 3px solid var(--tone); padding: 18px 18px 16px; position: relative;
        min-height: 106px; box-shadow: var(--shadow); }
    .kpi .lbl { font-size: 13px; font-weight: 500; color: var(--ink-3); }
    .kpi .val { font-size: 28px; font-weight: 600; margin-top: 10px; font-variant-numeric: tabular-nums; }
    .kpi .sub { font-size: 12px; color: var(--ink-3); margin-top: 2px; }
    .kpi .trend { position: absolute; right: 16px; bottom: 16px; text-align: center; font-size: 11px; font-weight: 500; color: var(--ink-3); }
    .kpi .trend .arr { width: 22px; height: 22px; border-radius: 50%; background: var(--surface-2); color: var(--tone);
        display: grid; place-items: center; margin: 0 auto 4px; }
    /* Class names are the old tile colours; each now only picks the accent line. */
    .kpi.pink { --tone: #d97706; } .kpi.green { --tone: #16a34a; } .kpi.orange { --tone: #6366f1; }

    .db-row { display: grid; grid-template-columns: 1fr 400px; gap: 22px; margin-bottom: 22px; align-items: start; }
    .db-row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; margin-bottom: 22px; }
    @media (max-width: 1200px) { .kpis { grid-template-columns: repeat(2, 1fr); } .db-row { grid-template-columns: 1fr; } }
    @media (max-width: 820px) { .db-row2 { grid-template-columns: 1fr; } .db-pill { margin: 0 0 16px; letter-spacing: .06em; } }
    @media (max-width: 560px) { .kpis { grid-template-columns: 1fr; gap: 14px; } }

    .chart .body { padding: 26px 30px; }
    .chart h3 { margin: 0 0 18px; font-size: 16px; font-weight: 600; }
    .chart .legend { display: flex; gap: 22px; align-items: baseline; margin-bottom: 8px; }
    .chart .legend b { font-size: 19px; }
    .chart .legend span { color: var(--ink-3); font-size: 13px; }
    .chart .dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; vertical-align: 2px; }
    .chart svg { width: 100%; height: auto; display: block; }
    .chart svg text { font-size: 11px; fill: var(--ink-3); font-family: inherit; }
    .chart svg .grid { stroke: var(--line); }
    .chart svg rect:hover { opacity: .8; }

    .rail { display: flex; flex-direction: column; gap: 20px; padding: 6px 0; }
    .rail .it { display: flex; align-items: center; gap: 16px; }
    .rail .ic { width: 48px; height: 48px; border-radius: var(--radius); background: var(--surface-2);
        display: grid; place-items: center; flex: none; }
    .rail .v { font-size: 17px; font-weight: 600; color: var(--ink); font-variant-numeric: tabular-nums; }
    .rail .l { font-size: 12px; color: var(--ink-3); margin-top: 2px; }

    .top .head { gap: 10px; justify-content: flex-start; }
    .top .cnt { background: var(--surface-2); border: 1px solid var(--line); border-radius: 999px; font-size: 11px;
        min-width: 20px; height: 20px; display: inline-grid; place-items: center; padding: 0 6px; }
    .news td.when { width: 150px; white-space: nowrap; color: var(--ink-3); font-family: var(--mono); font-size: 12px; }
</style>
@endpush

@php
    $money = fn (float $v, int $dp = 2) => '$' . number_format($v, $dp);

    // Chart geometry: two bars per day against two independent axes.
    $W = 760; $H = 270; $padL = 52; $padR = 52; $padT = 12; $padB = 30;
    $nice = function (float $v) {
        if ($v <= 0) return 1;
        $step = $v / 4;
        $mag = 10 ** floor(log10($step));
        foreach ([1, 2, 2.5, 5, 10] as $m) { if ($m * $mag >= $step) { return $m * $mag * 4; } }
        return $v;
    };
    // SMS counts are whole, so the axis top is a multiple of 4: all five labels stay integers (0-4 when empty).
    $maxSms = 4 * (int) ceil($nice((float) max(array_column($chart, 'sms'))) / 4);
    $maxEarn = $nice((float) max(array_column($chart, 'earn')));
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
    $slot = $plotW / count($chart);
    $bw = min(14, $slot / 3);
    $totalSms = array_sum(array_column($chart, 'sms'));
    $totalEarn = array_sum(array_column($chart, 'earn'));
    $pillNoun = ['My Clients' => 'CLIENTS', 'My Agents' => 'AGENTS'][$childLabel] ?? 'ACCOUNTS';
@endphp

@section('content')
@if ($user->hasRole('client'))
    <div class="db-pill">{{ number_format($numberCount) }} NUMBERS &middot; {{ number_format($smsToday) }} TODAY</div>
@else
    <div class="db-pill">{{ number_format($childCount) }} {{ $pillNoun }} &middot; {{ number_format($numberCount) }} NUMBERS</div>
@endif

<div class="kpis">
    <div class="kpi blue">
        <div class="lbl">SMS Today</div>
        <div class="val">{{ number_format($smsToday) }}</div>
    </div>
    <div class="kpi pink">
        <div class="lbl">SMS This Week</div>
        <div class="val">{{ number_format($smsWeek) }}</div>
        <div class="sub">Received since Monday</div>
        @if ($smsTrend !== null)
            <div class="trend" title="Daily average, last 7 days against last 30: {{ $smsTrend > 0 ? '+' : '' }}{{ $smsTrend }}%">
                <span class="arr"><x-icon :name="$smsTrend >= 0 ? 'arrow_up' : 'arrow_down'" size="14" /></span>7d vs 30d
            </div>
        @endif
    </div>
    @if ($hasEarnings)
        <div class="kpi green">
            <div class="lbl">Earnings Today</div>
            <div class="val">{{ $money($earnToday) }}</div>
        </div>
        <div class="kpi orange">
            <div class="lbl">Earnings This Month</div>
            <div class="val">{{ $money($earnMonth) }}</div>
            @if ($earnTrend !== null)
                <div class="trend" title="Daily average, last 7 days against last 30: {{ $earnTrend > 0 ? '+' : '' }}{{ $earnTrend }}%">
                    <span class="arr"><x-icon :name="$earnTrend >= 0 ? 'arrow_up' : 'arrow_down'" size="14" /></span>7d vs 30d
                </div>
            @endif
        </div>
    @else
        <div class="kpi green">
            <div class="lbl">SMS Yesterday</div>
            <div class="val">{{ number_format($smsYesterday) }}</div>
        </div>
        <div class="kpi orange">
            <div class="lbl">My Numbers</div>
            <div class="val">{{ number_format($numberCount) }}</div>
        </div>
    @endif
</div>

<div class="db-row">
    <div class="panel chart">
        <div class="body">
            <h3>Volume &middot; last {{ count($chart) }} days</h3>
            <div class="legend">
                <div><span class="dot" style="background:#0d9488"></span><b>{{ number_format($totalSms) }}</b> <span>SMS received</span></div>
                @if ($hasEarnings)
                    <div><span class="dot" style="background:#d97706"></span><b>{{ $money($totalEarn, 3) }}</b> <span>Earnings</span></div>
                @endif
            </div>
            <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="SMS received and earnings per day over the last {{ count($chart) }} days">
                @for ($i = 0; $i <= 4; $i++)
                    @php $gy = $padT + $plotH - $plotH * $i / 4; @endphp
                    <line class="grid" x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $gy }}" y2="{{ $gy }}" />
                    <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end">{{ number_format($maxSms * $i / 4) }}</text>
                    @if ($hasEarnings)
                        <text x="{{ $W - $padR + 8 }}" y="{{ $gy + 4 }}">${{ rtrim(rtrim(number_format($maxEarn * $i / 4, 2), '0'), '.') }}</text>
                    @endif
                @endfor
                @foreach ($chart as $i => $d)
                    @php
                        $cx = $padL + $slot * $i + $slot / 2;
                        $hs = $plotH * $d['sms'] / $maxSms;
                        $he = $plotH * $d['earn'] / $maxEarn;
                    @endphp
                    <rect x="{{ $hasEarnings ? $cx - $bw - 1 : $cx - $bw / 2 }}" y="{{ $padT + $plotH - $hs }}" width="{{ $bw }}" height="{{ $hs }}" rx="2" fill="#0d9488">
                        <title>{{ $d['day'] }}: {{ number_format($d['sms']) }} SMS</title>
                    </rect>
                    @if ($hasEarnings)
                        <rect x="{{ $cx + 1 }}" y="{{ $padT + $plotH - $he }}" width="{{ $bw }}" height="{{ $he }}" rx="2" fill="#d97706">
                            <title>{{ $d['day'] }}: {{ $money($d['earn'], 3) }}</title>
                        </rect>
                    @endif
                    @if ($i % 2 === 0)
                        <text x="{{ $cx }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $d['label'] }}</text>
                    @endif
                @endforeach
            </svg>
        </div>
    </div>

    <div class="rail">
        <div class="it">
            <span class="ic" style="color:var(--brand)"><x-icon name="assessment" size="22" /></span>
            <div><div class="v">{{ number_format($smsYesterday) }}</div><div class="l">SMS Yesterday</div></div>
        </div>
        @if ($hasEarnings)
            <div class="it">
                <span class="ic" style="color:#d97706"><x-icon name="payments" size="22" /></span>
                <div><div class="v">{{ $money($earnWeek) }}</div><div class="l">Earnings This Week</div></div>
            </div>
            <div class="it">
                <span class="ic" style="color:#16a34a"><x-icon name="check_circle" size="22" /></span>
                <div><div class="v">{{ $money($balance) }}</div><div class="l">Available Balance</div></div>
            </div>
            <div class="it">
                <span class="ic" style="color:#d97706"><x-icon name="schedule" size="22" /></span>
                <div><div class="v">{{ $money($maturing) }}</div><div class="l">Maturing</div></div>
            </div>
        @endif
        @if ($user->hasRole('client'))
            <div class="it">
                <span class="ic" style="color:#d97706"><x-icon name="phone" size="22" /></span>
                <div><div class="v">{{ number_format($numberCount) }}</div><div class="l">Assigned Numbers</div></div>
            </div>
        @endif
        @unless ($user->hasRole('client', 'test'))
            <div class="it">
                <span class="ic" style="color:#16a34a"><x-icon name="people" size="22" /></span>
                <div><div class="v">{{ number_format($childCount) }}</div><div class="l">{{ $childLabel }}</div></div>
            </div>
        @endunless
    </div>
</div>

<div class="db-row2">
    @unless ($user->hasRole('client', 'test'))
        <div class="panel top">
            <div class="head"><x-icon name="assessment" size="16" /> {{ $topPeopleLabel }} &middot; 30D <span class="cnt">{{ $topPeople->count() }}</span></div>
            <table>
                <tr><th>{{ $topPeopleLabel === 'Top Clients' ? 'Client' : 'Agent' }}</th><th class="num">SMS</th>@if ($hasEarnings)<th class="num">Earnings</th>@endif</tr>
                @forelse ($topPeople as $row)
                    <tr>
                        <td style="font-weight:600">{{ $row->name }}</td>
                        <td class="num">{{ number_format($row->sms) }}</td>
                        @if ($hasEarnings)<td class="num">{{ $money((float) $row->earn) }}</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="3" class="zx-empty">No SMS in the last 30 days.</td></tr>
                @endforelse
            </table>
        </div>
    @endunless
    <div class="panel top">
        <div class="head"><x-icon name="assessment" size="16" /> Top Ranges &middot; 30D <span class="cnt">{{ $topRanges->count() }}</span></div>
        <table>
            <tr><th>Range</th><th class="num">SMS</th>@if ($hasEarnings)<th class="num">Earnings</th>@endif</tr>
            @forelse ($topRanges as $row)
                <tr>
                    <td style="font-weight:600">{{ $row->name }}</td>
                    <td class="num">{{ number_format($row->sms) }}</td>
                    @if ($hasEarnings)<td class="num">{{ $money((float) $row->earn) }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="3" class="zx-empty">No SMS in the last 30 days.</td></tr>
            @endforelse
        </table>
    </div>
    @if ($user->hasRole('client'))
        <div class="panel top">
            <div class="head"><x-icon name="mail" size="16" /> Recent Inbound <span class="cnt">{{ $recent->count() }}</span></div>
            <table>
                @forelse ($recent as $r)
                    <tr>
                        <td><strong>{{ $r->msisdn }}</strong> <span style="color:var(--ink-3)">&larr; {{ $r->cli ?: '-' }}</span>
                            <span style="float:right;color:var(--ink-3);font-size:12px">{{ $r->received_at->diffForHumans(null, true, true) }} ago</span>
                            <div style="margin-top:4px;word-break:break-word">{{ $r->message }}</div></td>
                    </tr>
                @empty
                    <tr><td class="zx-empty">No SMS received yet.</td></tr>
                @endforelse
            </table>
        </div>
    @endif
</div>

@if ($news->isNotEmpty())
    <div class="panel news">
        <div class="head">News &amp; Updates</div>
        <table>
            @foreach ($news as $item)
                <tr>
                    <td class="when">{{ $item->created_at?->format('Y-m-d H:i') }}</td>
                    <td><strong>{{ $item->headline }}</strong><br>{{ $item->body }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif
@endsection
