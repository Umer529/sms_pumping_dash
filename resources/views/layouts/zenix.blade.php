<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $zxSettings = \App\Models\Setting::all(); @endphp
    <title>{{ $zxSettings['short_name'] ?? $zxSettings['site_name'] ?? 'ODIN SMS' }} | @yield('title')</title>
    @if (!empty($zxSettings['favicon_url']))
        <link rel="icon" href="{{ $zxSettings['favicon_url'] }}">
    @else
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @endif
    {{-- Set before paint, otherwise a dark-mode user gets a white flash on every page. --}}
    <script>document.documentElement.dataset.theme = localStorage.getItem('zx-theme') || 'light';</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Fira+Sans:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* The whole palette lives here so the dark toggle is one attribute flip
           and every page built on this layout follows without its own styles. */
        :root {
            --bg: #f2f5f4; --surface: #fff; --surface-2: #f6f8f7; --line: #dfe5e3;
            --ink: #12201e; --ink-2: #41504d; --ink-3: #5d6c69;
            /* --brand is for text and outlines and lightens in dark mode;
               --brand-fill sits under white text, so it stays dark in both themes. */
            --brand: #0f766e; --brand-fill: #0f766e; --brand-soft: #dff1ee;
            --green: #15803d; --red: #c8322b; --orange: #c2410c; --gray: #55635f; --info: #4f46e5;
            --side-bg: #0d2224; --side-line: #1b3537; --side-ink: #b9cbc8; --side-mute: #7c9591;
            --side-on: #5eead4; --side-on-bg: rgba(94,234,212,.12);
            --radius: 6px;
            --shadow: 0 1px 2px rgba(13,34,36,.06);
            --mono: "Fira Code", Consolas, "Liberation Mono", monospace;
        }
        html[data-theme="dark"] {
            --bg: #0a1315; --surface: #111d20; --surface-2: #0e181b;
            --line: #22343a; --ink: #e4eeed; --ink-2: #a8bbb9; --ink-3: #7f9693;
            --brand: #2dd4bf; --brand-soft: #123331;
            --side-bg: #0b1618; --side-line: #1a2a2e;
            --shadow: 0 1px 2px rgba(0,0,0,.5);
        }
        :focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
        /* Native controls (date pickers, select lists, scrollbars) follow the theme too. */
        html[data-theme="dark"] { color-scheme: dark; }
        /* Zero-specificity base so every field is themed, inside .zx-form or not. */
        :where(input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=color]), select, textarea) {
            background-color: var(--surface); color: var(--ink); border: 1px solid var(--line); }
        * { box-sizing: border-box; }
        input[type=file] { font: inherit; font-size: 13px; color: var(--ink-2); border: 0; background: none; }
        input[type=file]::file-selector-button { font: inherit; font-weight: 600; font-size: 13px; color: #fff;
            background: var(--gray); border: 0; border-radius: 5px; padding: 7px 14px; margin-right: 10px; cursor: pointer; }
        body { margin: 0; font-family: "Fira Sans", "Segoe UI", system-ui, Arial, sans-serif;
            font-variant-ligatures: none; background: var(--bg); font-size: 14px; color: var(--ink); }
        .zx-frame a { text-decoration: none; color: inherit; }

        /* Fixed sidebar: stays put while the content scrolls */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 240px; overflow-y: auto;
            background: var(--side-bg); border-right: 1px solid var(--side-line); z-index: 10; }
        /* Brand header: same height as the topbar so the two rules line up. */
        .sidebar .brand { height: 79px; display: flex; align-items: center; padding: 0 20px; gap: 10px;
            border-bottom: 1px solid var(--side-line); text-decoration: none; }
        .sidebar .brand img { max-height: 42px; max-width: 170px; }
        .sidebar .brand .mark { width: 34px; height: 34px; flex: none; color: var(--side-on); }
        .sidebar .brand .word { font-size: 17px; font-weight: 700; letter-spacing: .02em; color: #fff; }
        .sidebar .brand .word span { color: var(--side-on); margin-left: 4px; font-weight: 500; }
        .sidebar .nav-label { font-size: 11px; font-weight: 600; letter-spacing: .08em; color: var(--side-mute);
            padding: 18px 22px 6px; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; margin: 1px 10px; padding: 9px 12px;
            border-radius: var(--radius); font-weight: 500; font-size: 14px; color: var(--side-ink);
            cursor: pointer; position: relative; }
        .sidebar nav .grp-head::after { content: "\203A"; position: absolute; right: 12px;
            font-size: 18px; line-height: 1; transition: transform .2s ease; }
        .sidebar nav .grp.open > .grp-head::after { transform: rotate(90deg); }
        .sidebar nav a.active { color: var(--side-on); font-weight: 600; background: var(--side-on-bg); }
        .sidebar nav a:hover:not(.active) { background: rgba(255,255,255,.05); color: #fff; }
        /* Accordion: one group open at a time, sliding open and shut */
        .sidebar nav .grp-items { max-height: 0; overflow: hidden; transition: max-height .3s ease; }
        .sidebar nav .grp.open > .grp-items { max-height: 460px; }
        .sidebar nav .grp-items { margin-left: 31px; border-left: 1px solid var(--side-line); }
        .sidebar nav .grp-items a { margin-left: 8px; padding: 7px 12px; font-size: 13px; }
        .sidebar nav .icon { flex: none; color: var(--side-mute); }
        .sidebar nav a.active .icon, .sidebar nav .grp.open > .grp-head .icon { color: var(--side-on); }
        .sidebar nav .grp.open > .grp-head { color: #fff; }

        .main { margin-left: 240px; min-width: 0; }
        .topbar { background: var(--surface); border-bottom: 1px solid var(--line); display: flex;
            justify-content: space-between; align-items: center; padding: 14px 28px; }
        .topbar .logo { font-size: 18px; font-weight: 600; letter-spacing: -.01em; color: var(--ink);
            display: flex; align-items: center; gap: 16px; }
        .topbar .logo span { color: inherit; }
        .topbar .logo .utc { font-size: 13px; font-weight: 500; color: var(--ink-3); font-family: var(--mono); }
        .topbar .user { display: flex; align-items: center; gap: 10px; }
        .topbar .icon-btn { width: 36px; height: 36px; border-radius: var(--radius); border: 1px solid var(--line);
            background: var(--surface); color: var(--ink-2); cursor: pointer; display: grid; place-items: center; }
        .topbar .icon-btn:hover { background: var(--surface-2); }
        .topbar .chip { display: flex; align-items: center; gap: 10px; padding: 4px 10px 4px 4px;
            border: 1px solid var(--line); border-radius: 999px; padding-right: 14px; }
        .topbar .chip .av { width: 30px; height: 30px; border-radius: 50%; background: var(--brand-fill);
            color: #fff; display: grid; place-items: center; font-weight: 700; }
        .topbar .chip .nm { font-weight: 700; font-size: 13px; line-height: 1.1; }
        .topbar .chip .rl { font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: var(--ink-3); }
        .topbar .user form button { background: none; border: 1px solid var(--line); color: var(--ink-2);
            padding: 7px 14px; border-radius: var(--radius); cursor: pointer; font-weight: 600; font-size: 13px; }
        .topbar .user form button:hover { background: var(--surface-2); color: var(--red); }

        .zx-content { padding: 28px; }
        .page-title { font-size: 22px; font-weight: 600; margin: 0 0 4px; }
        .breadcrumb { background: none; padding: 0; margin-bottom: 26px; color: var(--ink-3); font-size: 13px; }
        .breadcrumb a { color: var(--brand); font-weight: 500; }

        /* Panels and tables, shared by the module pages */
        .panel { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius);
            margin-bottom: 22px; box-shadow: var(--shadow); overflow: auto; } /* a too-wide table scrolls instead of being cut off */
        .panel .head { border-bottom: 1px solid var(--line); padding: 14px 20px;
            font-weight: 600; font-size: 14px; box-shadow: inset 3px 0 0 var(--brand);
            display: flex; justify-content: space-between; align-items: center; }
        .panel .body { padding: 20px; }
        .panel table { width: 100%; border-collapse: collapse; }
        .panel th, .panel td { padding: 13px 10px; text-align: left; border-bottom: 1px solid var(--line);
            font-size: 13px; }
        .panel :is(th, td):first-child { padding-left: 20px; } .panel :is(th, td):last-child { padding-right: 20px; }
        .panel th { font-weight: 600; font-size: 12px; color: var(--ink-3); border-bottom: 2px solid var(--line); }
        .panel tbody tr:hover td, .panel tr:hover td { background: var(--surface-2); }
        .panel tr:last-child td { border-bottom: none; }
        .panel td.num, .panel th.num { text-align: right; font-family: var(--mono); font-weight: 500; white-space: nowrap; }
        .panel th.num { font-family: inherit; font-weight: 600; white-space: normal; } /* headers may wrap; the figures never do */
        .zx-empty { padding: 20px; color: var(--ink-3); }

        /* One soft tint per meaning, dark text on a light fill, for every state any page uses.
           Pages must not restyle .badge: that is how green-on-green crept in. */
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 11px;
            font-weight: 600; letter-spacing: .02em; white-space: nowrap; line-height: 1.2;
            background: #eef2f7; color: #475569; }
        .badge.delivered, .badge.online, .badge.listening, .badge.bound, .badge.enabled, .badge.active,
        .badge.paid, .badge.complete, .badge.assigned { background: #dcfce7; color: #166534; }
        .badge.rejected, .badge.error, .badge.failed-hard { background: #fee2e2; color: #991b1b; }
        .badge.pending, .badge.requested, .badge.warn { background: #fef3c7; color: #92400e; }
        .badge.approved, .badge.test, .badge.mode { background: #e0e7ff; color: #3730a3; }
        .badge.failed, .badge.stopped, .badge.disabled, .badge.term, .badge.free { background: #eef2f7; color: #475569; }
        html[data-theme="dark"] .badge { filter: saturate(1.2) brightness(.92); }
        .zx-btn { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; text-decoration: none; border: none; border-radius: 5px; color: #fff; cursor: pointer;
            padding: 8px 14px; font-size: 13px; font-weight: 500; transition: filter .15s ease; }
        a.zx-btn { color: #fff; }
        .zx-btn:has(> .mi:only-child) { padding: 8px 9px; } /* icon-only buttons: square, not text-padded */
        .zx-btn.blue { background: var(--brand-fill); }
        .zx-btn.green { background: var(--green); }
        .zx-btn.red { background: var(--red); }
        .zx-btn.orange { background: var(--orange); }
        .zx-btn.gray { background: var(--gray); }
        .zx-btn:hover { filter: brightness(1.08); }

        .code-dark { background: #0b1a1c; color: #d5e3e1; border-radius: var(--radius); padding: 16px 20px;
            font-family: var(--mono); font-size: 13px; overflow-x: auto; white-space: pre; }
        .code-chip { background: var(--brand-soft); color: var(--brand); font-family: var(--mono);
            font-size: 12px; padding: 3px 8px; border-radius: 4px; }
        .info-lead { margin: 0 0 20px; color: var(--ink-2); line-height: 1.6; }
        .err-toggle { display: block; font-size: 11px; color: var(--red); margin-top: 3px; }
        .err-detail { margin-top: 4px; padding: 8px 10px; background: #fee2e2; border-radius: 6px;
            font-family: var(--mono); font-size: 11px; color: #991b1b; white-space: pre-wrap; }

        /* Simple stacked forms used by the add-connection panels */
        .zx-form .row2 { display: grid; grid-template-columns: 180px 1fr; gap: 10px; align-items: center;
            margin-bottom: 14px; max-width: 760px; }
        .zx-form label { font-weight: 600; font-size: 13px; }
        /* :where() keeps this at class specificity so page rules can set widths */
        .zx-form :where(input[type=text], input[type=number], input[type=password],
            input[type=email], input[type=search], input[type=url], select, textarea) {
            border: 1px solid var(--line); border-radius: 5px; padding: 9px 12px; font-size: 13px; width: 100%;
            background: var(--surface); color: var(--ink); font-family: inherit; }
        .zx-form input:focus, .zx-form select:focus, .zx-form textarea:focus {
            outline: none; border-color: var(--brand); box-shadow: 0 0 0 3px var(--brand-soft); }
        .zx-form .hint { color: var(--ink-3); font-size: 12px; }

        /* Modal dialogs (add-connection forms) */
        dialog.zx-modal { border: none; border-radius: 8px; padding: 0; width: 960px; max-width: 95vw;
            box-shadow: 0 20px 60px rgba(16,24,40,.25); background: var(--surface); color: var(--ink); }
        dialog.zx-modal::backdrop { background: rgba(6,19,20,.6); }
        .zx-modal .m-head { padding: 16px 22px; border-bottom: 1px solid var(--line); font-weight: 600;
            font-size: 16px; display: flex; justify-content: space-between; align-items: center; }
        .zx-modal .m-head button { background: none; border: none; font-size: 20px; color: var(--ink-3); cursor: pointer; }
        .zx-modal .m-body { padding: 10px 22px 22px; display: grid; grid-template-columns: 1fr 1fr; gap: 0 32px; }
        @media (max-width: 900px) { .zx-modal .m-body { grid-template-columns: 1fr; } }
        .zx-modal .m-foot { padding: 14px 22px; border-top: 1px solid var(--line); background: var(--surface-2);
            display: flex; justify-content: flex-end; gap: 8px; }
        .zx-modal label.f { display: block; font-weight: 600; margin: 14px 0 6px; font-size: 13px; }
        .zx-modal .req { color: var(--red); }
        .zx-modal .hint2 { color: var(--ink-3); font-size: 12px; margin: 5px 0 0; }
        .zx-modal .pair { display: flex; gap: 10px; }
        .zx-modal .pair > * { flex: 1; }

        .zx-footer { display: flex; justify-content: space-between; color: var(--ink-3);
            padding: 28px 2px 12px; font-size: 13px; }

        .flash-ok { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; border-radius: var(--radius);
            padding: 12px 16px; margin-bottom: 18px; font-weight: 500; }
        /* Full-screen pages (chat): no sidebar, no page chrome. */
        body.zx-bare .sidebar, body.zx-bare .page-title, body.zx-bare .breadcrumb,
        body.zx-bare .zx-footer { display: none; }
        body.zx-bare .main { margin-left: 0; }
        body.zx-bare .zx-content { padding: 10px; }

        .zx-pager { display: inline-flex; gap: 4px; flex-wrap: wrap; padding: 12px 20px; }
        .zx-pager a, .zx-pager span { min-width: 34px; padding: 7px 11px; border-radius: 5px; font-size: 13px;
            text-align: center; border: 1px solid var(--line); background: var(--surface); color: var(--ink-2); }
        .zx-pager a:hover { background: var(--surface-2); color: var(--brand); }
        .zx-pager .on { background: var(--brand-fill); border-color: var(--brand-fill); color: #fff; font-weight: 600; }
        .zx-pager .off { color: var(--ink-3); opacity: .6; }
        .pn-foot .zx-pager, .cli-page .zx-pager { padding: 0; }

        .flash-err { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; border-radius: var(--radius);
            padding: 12px 16px; margin-bottom: 18px; font-weight: 500; }

        /* ---- Tablet and phone: the sidebar becomes a drawer behind a menu button ---- */
        .topbar .menu-btn, .zx-scrim { display: none; }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); transition: transform .25s ease; z-index: 40;
                box-shadow: 0 0 40px rgba(0,0,0,.25); }
            body.nav-open .sidebar { transform: none; }
            .zx-scrim { position: fixed; inset: 0; background: rgba(6,19,20,.55); z-index: 30; }
            body.nav-open .zx-scrim { display: block; }
            body.nav-open { overflow: hidden; }
            .main { margin-left: 0; }
            .topbar { padding: 12px 18px; gap: 12px; position: sticky; top: 0; z-index: 20; }
            .topbar .menu-btn { display: grid; }
            .topbar .logo { gap: 10px; min-width: 0; flex: 1; }
            .zx-content { padding: 22px 18px; }
        }
        @media (max-width: 640px) {
            .topbar .logo .utc, .topbar .chip > span:not(.av) { display: none; }
            .topbar .chip { padding: 3px; }
            .topbar .logo { font-size: 16px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .topbar .user { gap: 6px; }
            .topbar .user form button { padding: 7px 10px; }
            .zx-content { padding: 18px 12px; }
            .page-title { font-size: 22px; }
            .breadcrumb { margin-bottom: 18px; }
            .panel { margin-bottom: 16px; }
            .panel .head { flex-wrap: wrap; gap: 10px; padding: 14px 16px; }
            .panel .body { padding: 16px; }
            .zx-form .row2 { grid-template-columns: 1fr; gap: 6px; }
            .zx-content .zx-form .row2 label { text-align: left; }
            dialog.zx-modal { max-width: 100vw; width: 100vw; max-height: 100dvh; border-radius: 0; margin: 0; }
            .zx-modal .m-body { padding: 6px 16px 16px; }
            .zx-modal .pair, .zx-content .pair2 { flex-wrap: wrap; display: flex; }
            .zx-modal .pair > *, .zx-content .pair2 > * { flex: 1 1 100%; }
            /* Filter bars (flex forms without label rows): full-width fields read better than ragged ones. */
            .zx-content form.zx-form:not(:has(.row2)) > :is(input, select) { flex: 1 1 100%; width: 100%; min-width: 0; }
        }
    </style>
    @stack('styles')
</head>
<body class="@hasSection('bare') zx-bare @endif">
@php $zxUser = auth()->user(); @endphp
<div class="zx-frame">
    <aside class="sidebar" id="zxSidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            @if (!empty($zxSettings['panel_logo_url']))
                <img src="{{ $zxSettings['panel_logo_url'] }}" alt="{{ $zxSettings['site_name'] ?? 'ODIN SMS' }}">
            @else
                @php [$zxW1, $zxW2] = explode(' ', $zxSettings['site_name'] ?? 'ODIN SMS', 2) + [1 => ''] @endphp
                @include('partials.odin-mark', ['class' => 'mark'])
                <span class="word">{{ $zxW1 }}@if ($zxW2 !== '')<span>{{ $zxW2 }}</span>@endif</span>
            @endif
        </a>
        @php
            // The IMS menu. Each entry: label, icon, route, the route pattern(s)
            // that mark it active, and the roles that see it (null = everyone).
            // A group is shown when any child is visible, open when any is active.
            $L = fn ($label, $route, $match, $roles = null, $icon = null) => compact('label', 'route', 'match', 'roles', 'icon');
            $G = fn ($label, $icon, $items) => ['label' => $label, 'icon' => $icon, 'items' => $items];
            $earners = ['agent', 'manager', 'client'];
            $panel = ['agent', 'manager', 'admin', 'client'];

            $zxMenu = [
                'MAIN' => [
                    $L('Dashboard', 'dashboard', 'dashboard', null, 'dashboard'),
                    $L('CLI Search', 'cli-search.index', 'cli-search.*', $panel, 'search'),
                    $L('Chat', 'chat.index', 'chat.*', null, 'chat'),
                    $G('SMS Module', 'mail', [
                        $L('Number Pool', 'admin.pool.index', 'admin.pool.*', ['admin']),
                        $L('SMS Ranges', 'admin.ranges.index', 'admin.ranges.*', ['admin']),
                        $L('SMS Ranges', 'request-numbers.index', 'request-numbers.*', ['agent']),
                        $L('My Numbers', 'numbers.index', 'numbers.*'),
                        $L('Bulk Add', 'bulk-add.index', 'bulk-add.*', ['agent']),
                        $L('Allocate Numbers', 'allocate.index', 'allocate.*', ['manager', 'admin']),
                        $L('Unassign Numbers', 'unassign.index', 'unassign.*', ['manager', 'admin']),
                        $L('CLI Limits', 'admin.cli-lists.index', 'admin.cli-lists.*', ['admin']),
                    ]),
                    $L('SMS Test Panel', 'test-panel.index', 'test-panel.*', $panel, 'science'),
                    $G('Users', 'people', [
                        $L('Manage Manager', 'admin.managers.index', 'admin.managers.*', ['admin']),
                        $L('Manage Agent', 'admin.agents.index', 'admin.agents.*', ['admin']),
                        $L('Agent Performance', 'admin.performance.index', 'admin.performance.*', ['admin']),
                        $L('Test Accounts', 'admin.test-accounts.index', 'admin.test-accounts.*', ['admin']),
                        $L('Client Accounts', 'admin.clients.index', 'admin.clients.*', ['admin']),
                        $L('My Clients', 'clients.index', 'clients.*', ['agent']),
                        $L('My Agents', 'clients.index', 'clients.*', ['manager']),
                        $L('Notifications', 'notifications.index', 'notifications.*', ['agent', 'manager', 'client', 'test']),
                        $L('News & Updates', 'admin.news.index', 'admin.news.*', ['admin']),
                        $L('WhatsApp Bot', 'admin.whatsapp.index', 'admin.whatsapp.index', ['admin']),
                        $L('Bot Control', 'admin.whatsapp.control', 'admin.whatsapp.control', ['admin']),
                    ]),
                    $G('SMPP Module', 'antenna', [
                        $L('SMPP Receive', 'admin.smpp.index', ['admin.smpp.index', 'admin.smpp.log'], ['admin']),
                        $L('SMPP Send', 'admin.smpp.send', 'admin.smpp.send', ['admin']),
                        $L('CR API Connection', 'admin.crapi.index', 'admin.crapi.*', ['admin']),
                    ]),
                    $G('HTTP Module', 'language', [
                        $L('HTTP Receive', 'admin.http-receive.index', 'admin.http-receive.*', ['admin']),
                        $L('HTTP Send', 'admin.http-send.index', 'admin.http-send.*', ['admin']),
                    ]),
                ],
                'STATS & FINANCE' => [
                    $G('CDR & Statistics', 'assessment', [
                        $L('SMS Details Stats', 'admin.sms.details', 'admin.sms.details', ['admin']),
                        $L('Summary SMS Reports', 'admin.sms.summary', 'admin.sms.summary', ['admin']),
                        $L('Agent SMS Stats', 'admin.sms.agent-stats', 'admin.sms.agent-stats', ['admin']),
                        $L('Range SMS Stats', 'admin.sms.range-stats', 'admin.sms.range-stats', ['admin']),
                        $L('Failed SMS Stats', 'admin.sms.failed', 'admin.sms.failed', ['admin']),
                    ]),
                    $L('CDR & Statistics', 'my-sms.index', 'my-sms.*', ['agent', 'manager', 'client'], 'assessment'),
                    $L('Credit Notes', 'admin.credit-notes.index', 'admin.credit-notes.*', ['admin'], 'receipt'),
                    $L('Credit Notes', 'credits.index', 'credits.*', $earners, 'receipt'),
                    $L('Payment Requests', 'admin.payment-requests.index', 'admin.payment-requests.*', ['admin'], 'payments'),
                    $L('Payment Requests', 'payouts.index', 'payouts.*', $earners, 'payments'),
                    $G('Account', 'settings', [
                        $L('My Profile', 'profile.edit', 'profile.*'),
                        $L('REST API', 'rest-api.index', 'rest-api.*', ['agent', 'manager', 'client']),
                        $L('Audit Log', 'audit.index', 'audit.*'),
                        $L('Settings', 'admin.settings.edit', 'admin.settings.*', ['admin']),
                    ]),
                ],
            ];
            $zxSees = fn ($item) => $item['roles'] === null || in_array($zxUser->role, $item['roles'], true);
            $zxOn = fn ($item) => request()->routeIs(...(array) $item['match']);
        @endphp
        <nav>
            @foreach ($zxMenu as $section => $entries)
                <div class="nav-label">{{ $section }}</div>
                @foreach ($entries as $entry)
                    @if (isset($entry['items']))
                        @php $zxKids = array_values(array_filter($entry['items'], $zxSees)); @endphp
                        @continue($zxKids === [])
                        @php $zxOpen = collect($zxKids)->contains($zxOn); @endphp
                        <div class="grp {{ $zxOpen ? 'open' : '' }}">
                            <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon :name="$entry['icon']" class="icon" />{{ $entry['label'] }}</a>
                            <div class="grp-items">
                                @foreach ($zxKids as $kid)
                                    <a href="{{ route($kid['route']) }}" class="{{ $zxOn($kid) ? 'active' : '' }}">{{ $kid['label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @elseif ($zxSees($entry))
                        <a href="{{ route($entry['route']) }}" class="{{ $zxOn($entry) ? 'active' : '' }}">
                            <x-icon :name="$entry['icon']" class="icon" />{{ $entry['label'] }}</a>
                    @endif
                @endforeach
            @endforeach
        </nav>
    </aside>

    <div class="zx-scrim" onclick="zxNav(false)"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" onclick="zxNav()" aria-label="Open menu" aria-controls="zxSidebar"><x-icon name="menu" size="20" /></button>
            <div class="logo">
                @if (!empty($zxSettings['panel_logo_url']))
                    <img src="{{ $zxSettings['panel_logo_url'] }}" alt="{{ $zxSettings['site_name'] ?? 'ODIN SMS' }}" style="max-height:34px;vertical-align:middle">
                @else
                    {{ $zxSettings['site_name'] ?? 'ODIN SMS' }}
                @endif
                <span class="utc" id="zxUtc">{{ now()->utc()->format('Y-m-d H:i:s') }} UTC</span>
            </div>
            <div class="user">
                <button type="button" class="icon-btn" onclick="zxTheme()" title="Light / dark"><x-icon name="dark" size="18" /></button>
                <div class="chip">
                    <span class="av">{{ strtoupper(substr($zxUser->username, 0, 1)) }}</span>
                    <span>
                        <span class="nm">{{ $zxUser->username }}</span><br>
                        <span class="rl">{{ $zxUser->role }}</span>
                    </span>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
        </header>

        <div class="zx-content">
            <h1 class="page-title">@yield('title')</h1>
            <div class="breadcrumb"><a href="{{ route('dashboard') }}">Home</a> &raquo; @yield('title')</div>

            @if (session('status'))
                <div class="flash-ok">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash-err">{{ $errors->first() }}</div>
            @endif

            @yield('content')

            <div class="zx-footer">
                <span>{{ $zxSettings['site_name'] ?? 'ODIN SMS' }} &mdash; {{ $zxSettings['footer_text'] ?? 'IPRN Billing & SMS Platform' }}</span>
                <span>{{ now()->year }}</span>
            </div>
        </div>
    </div>
</div>
<script>
    // Sidebar accordion: opening a module group slides the others shut.
    function zxGroup(head) {
        const grp = head.parentElement;
        document.querySelectorAll('.sidebar .grp.open').forEach(g => {
            if (g !== grp) g.classList.remove('open');
        });
        grp.classList.toggle('open');
    }

    // navigator.clipboard exists only on https/localhost; plain-http installs fall back to execCommand.
    function zxCopy(text) {
        if (navigator.clipboard) return navigator.clipboard.writeText(text);
        const ta = Object.assign(document.createElement('textarea'), { value: text });
        ta.style.cssText = 'position:fixed;opacity:0';
        document.body.appendChild(ta); ta.select();
        const ok = document.execCommand('copy'); ta.remove();
        return ok ? Promise.resolve() : Promise.reject(new Error('copy refused'));
    }

    // Export the table in the button's panel: what is on screen, minus checkbox and button columns.
    function zxExport(btn, kind, name) {
        const table = btn.closest('.panel').querySelector('table');
        if (!table) { alert('Nothing to export.'); return; }
        const skip = new Set();
        [...table.rows].forEach((r) => [...r.cells].forEach((c, i) => { if (c.querySelector('button, input[type=checkbox]')) skip.add(i); }));
        const rows = [...table.rows].map((r) => [...r.cells]
            .filter((c, i) => !skip.has(i))
            .map((c) => c.textContent.replace(/\s+/g, ' ').trim()));
        const tsv = rows.map((r) => r.join('\t')).join('\n');
        if (kind === 'copy') {
            zxCopy(tsv).then(() => { const t = btn.textContent; btn.textContent = 'Copied'; setTimeout(() => btn.textContent = t, 1200); });
            return;
        }
        // shortcut: Excel gets an HTML table saved as .xls (Excel asks once before opening it); switch to a real .xlsx writer if that prompt matters.
        const esc = (v) => v.replace(/&/g, '&amp;').replace(/</g, '&lt;');
        const body = {
            txt: tsv,
            // A leading = + - @ would run as a formula when the file is opened.
            csv: rows.map((r) => r.map((v) => '"' + (/^[=+\-@]/.test(v) ? "'" : '') + v.replace(/"/g, '""') + '"').join(',')).join('\r\n'),
            xls: '<html><head><meta charset="utf-8"></head><body><table>' + rows.map((r) => '<tr>' + r.map((v) => '<td style="mso-number-format:\'\\@\'">' + esc(v) + '</td>').join('') + '</tr>').join('') + '</table></body></html>',
        }[kind];
        const a = Object.assign(document.createElement('a'), {
            href: URL.createObjectURL(new Blob(['\ufeff' + body], { type: kind === 'xls' ? 'application/vnd.ms-excel' : 'text/plain' })),
            download: name + '.' + kind,
        });
        document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(a.href);
    }

    // Drawer menu on tablet/phone; picking a page or pressing Escape closes it.
    function zxNav(open) {
        document.body.classList.toggle('nav-open', open);
    }
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') zxNav(false); });
    document.querySelectorAll('#zxSidebar nav a[href]:not(.grp-head)').forEach((a) => a.addEventListener('click', () => zxNav(false)));

    // Theme choice is per browser, not per account, so it lives in localStorage.
    function zxTheme() {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        localStorage.setItem('zx-theme', next);
    }

    setInterval(() => {
        const el = document.getElementById('zxUtc');
        if (el) el.textContent = new Date().toISOString().slice(0, 19).replace('T', ' ') + ' UTC';
    }, 1000);
</script>
</body>
</html>
