<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($zxSettings = \App\Models\Setting::all())
    <title>{{ $zxSettings['short_name'] ?? $zxSettings['site_name'] ?? 'ZENIX' }} | @yield('title')</title>
    @if (!empty($zxSettings['favicon_url']))
        <link rel="icon" href="{{ $zxSettings['favicon_url'] }}">
    @endif
    {{-- Set before paint, otherwise a dark-mode user gets a white flash on every page. --}}
    <script>document.documentElement.dataset.theme = localStorage.getItem('zx-theme') || 'light';</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* The whole palette lives here so the dark toggle is one attribute flip
           and every page built on this layout follows without its own styles. */
        :root {
            --bg: #eef1f8; --surface: #fff; --surface-2: #f8fafc; --line: #e8ecf3;
            --ink: #1a202c; --ink-2: #4a5568; --ink-3: #94a3b8;
            --brand: #1554d1; --brand-soft: #eaf0fd;
            --green: #16a34a; --red: #e3342f; --orange: #f97316; --gray: #64748b;
            --shadow: 0 1px 3px rgba(16,24,40,.06), 0 1px 2px rgba(16,24,40,.04);
            --mono: "SFMono-Regular", Consolas, "Liberation Mono", monospace;
        }
        html[data-theme="dark"] {
            --bg: #0f172a; --surface: #1e293b; --surface-2: #172034;
            --line: #2b3850; --ink: #e8edf7; --ink-2: #b4c0d4; --ink-3: #7b8aa3;
            --brand: #4b86f5; --brand-soft: #1d2f55;
            --shadow: 0 1px 3px rgba(0,0,0,.4);
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Inter", "Segoe UI", system-ui, Arial, sans-serif;
            background: var(--bg); font-size: 14px; color: var(--ink); }
        .zx-frame a { text-decoration: none; color: inherit; }

        /* Fixed sidebar: stays put while the content scrolls */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 240px; overflow-y: auto;
            background: var(--surface); border-right: 1px solid var(--line); z-index: 10; }
        /* Brand header: same height as the topbar so the two rules line up. */
        .sidebar .brand { height: 79px; display: flex; align-items: center; justify-content: center; gap: 10px;
            border-bottom: 1px solid var(--line); text-decoration: none; }
        .sidebar .brand img { max-height: 42px; max-width: 170px; }
        .sidebar .brand .mark { width: 34px; height: 34px; border-radius: 9px; display: grid; place-items: center;
            background: linear-gradient(135deg, var(--brand), #7c3aed); color: #fff; font-weight: 800; font-size: 18px; }
        .sidebar .brand .word { font-size: 19px; font-weight: 800; letter-spacing: -.01em; color: var(--ink); }
        .sidebar .brand .word span { color: var(--brand); margin-left: 4px; }
        .sidebar .nav-label { font-size: 11px; font-weight: 700; letter-spacing: .1em; color: var(--ink-3);
            padding: 16px 20px 6px; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; padding: 10px 20px;
            font-weight: 500; font-size: 14px; color: var(--ink-2); cursor: pointer; position: relative; }
        .sidebar nav .grp-head::after { content: "\203A"; position: absolute; right: 20px;
            font-size: 18px; line-height: 1; transition: transform .2s ease; }
        .sidebar nav .grp.open > .grp-head::after { transform: rotate(90deg); }
        .sidebar nav a.active { color: var(--brand); font-weight: 600; background: var(--brand-soft); }
        .sidebar nav a.active::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0;
            width: 3px; background: var(--brand); }
        .sidebar nav a:hover:not(.active) { background: var(--surface-2); color: var(--ink); }
        /* Accordion: one group open at a time, sliding open and shut */
        .sidebar nav .grp-items { max-height: 0; overflow: hidden; transition: max-height .3s ease; }
        .sidebar nav .grp.open > .grp-items { max-height: 460px; }
        .sidebar nav .grp-items a { padding-left: 52px; font-size: 13px; }
        .sidebar nav .grp-items a::before { content: "\203A"; position: absolute; left: 32px; color: var(--ink-3); }
        .sidebar nav .icon { flex: none; color: var(--ink-2); opacity: .85; }
        .sidebar nav a.active .icon, .sidebar nav .grp.open > .grp-head .icon { color: var(--brand); }
        .sidebar nav .grp.open > .grp-head { color: var(--brand); }

        .main { margin-left: 240px; min-width: 0; }
        .topbar { background: var(--surface); border-bottom: 1px solid var(--line); display: flex;
            justify-content: space-between; align-items: center; padding: 14px 28px; }
        .topbar .logo { font-size: 18px; font-weight: 600; letter-spacing: -.01em; color: var(--ink);
            display: flex; align-items: center; gap: 16px; }
        .topbar .logo span { color: inherit; }
        .topbar .logo .utc { font-size: 13px; font-weight: 500; color: var(--ink-3); font-family: var(--mono); }
        .topbar .user { display: flex; align-items: center; gap: 10px; }
        .topbar .icon-btn { width: 36px; height: 36px; border-radius: 9px; border: 1px solid var(--line);
            background: var(--surface); color: var(--ink-2); cursor: pointer; display: grid; place-items: center; }
        .topbar .icon-btn:hover { background: var(--surface-2); }
        .topbar .chip { display: flex; align-items: center; gap: 10px; padding: 4px 10px 4px 4px;
            border: 1px solid var(--line); border-radius: 10px; }
        .topbar .chip .av { width: 30px; height: 30px; border-radius: 7px; background: var(--brand);
            color: #fff; display: grid; place-items: center; font-weight: 700; }
        .topbar .chip .nm { font-weight: 700; font-size: 13px; line-height: 1.1; }
        .topbar .chip .rl { font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: var(--ink-3); }
        .topbar .user form button { background: none; border: 1px solid var(--line); color: var(--ink-2);
            padding: 7px 14px; border-radius: 9px; cursor: pointer; font-weight: 600; font-size: 13px; }
        .topbar .user form button:hover { background: var(--surface-2); color: var(--red); }

        .zx-content { padding: 28px; }
        .page-title { font-size: 28px; font-weight: 700; margin: 0 0 4px; letter-spacing: -.02em; }
        .breadcrumb { background: none; padding: 0; margin-bottom: 26px; color: var(--ink-3); font-size: 13px; }
        .breadcrumb a { color: var(--brand); font-weight: 500; }

        /* Panels and tables, shared by the module pages */
        .panel { background: var(--surface); border: 1px solid var(--line); border-radius: 12px;
            margin-bottom: 22px; box-shadow: var(--shadow); overflow: hidden; }
        .panel .head { border-bottom: 1px solid var(--line); padding: 16px 20px;
            font-weight: 700; text-transform: uppercase; font-size: 12px; letter-spacing: .06em;
            display: flex; justify-content: space-between; align-items: center; }
        .panel .body { padding: 20px; }
        .panel table { width: 100%; border-collapse: collapse; }
        .panel th, .panel td { padding: 13px 20px; text-align: left; border-bottom: 1px solid var(--line);
            font-size: 13px; }
        .panel th { font-weight: 700; font-size: 11px; letter-spacing: .07em; text-transform: uppercase;
            color: var(--ink-2); background: var(--surface-2); }
        .panel tbody tr:hover td, .panel tr:hover td { background: var(--surface-2); }
        .panel tr:last-child td { border-bottom: none; }
        .panel td.num, .panel th.num { text-align: right; font-family: var(--mono); font-weight: 600; }
        .zx-empty { padding: 20px; color: var(--ink-3); }

        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px;
            font-size: 11px; font-weight: 700; letter-spacing: .03em; }
        .badge.delivered, .badge.online, .badge.listening, .badge.bound, .badge.enabled {
            background: #dcfce7; color: #15803d; }
        .badge.rejected, .badge.error { background: #fee2e2; color: #b91c1c; }
        .badge.failed, .badge.stopped, .badge.disabled { background: #e8edf3; color: #475569; }
        .badge.mode { background: #e0e7ff; color: #3730a3; }

        .zx-btn { display: inline-block; border: none; border-radius: 8px; color: #fff; cursor: pointer;
            padding: 8px 16px; font-size: 13px; font-weight: 600; transition: filter .15s ease; }
        a.zx-btn { color: #fff; }
        .zx-btn.blue { background: var(--brand); }
        .zx-btn.green { background: var(--green); }
        .zx-btn.red { background: var(--red); }
        .zx-btn.orange { background: var(--orange); }
        .zx-btn.gray { background: var(--gray); }
        .zx-btn:hover { filter: brightness(1.08); }

        .code-dark { background: #0f1729; color: #d8dee9; border-radius: 10px; padding: 16px 20px;
            font-family: var(--mono); font-size: 13px; overflow-x: auto; white-space: pre; }
        .code-chip { background: var(--brand-soft); color: var(--brand); font-family: var(--mono);
            font-size: 12px; padding: 3px 8px; border-radius: 6px; }
        .info-lead { margin: 0 0 20px; color: var(--ink-2); line-height: 1.6; }
        .err-toggle { display: block; font-size: 11px; color: var(--red); margin-top: 3px; }
        .err-detail { margin-top: 4px; padding: 8px 10px; background: #fee2e2; border-radius: 6px;
            font-family: var(--mono); font-size: 11px; color: #991b1b; white-space: pre-wrap; }

        /* Simple stacked forms used by the add-connection panels */
        .zx-form .row2 { display: grid; grid-template-columns: 180px 1fr; gap: 10px; align-items: center;
            margin-bottom: 14px; max-width: 760px; }
        .zx-form label { font-weight: 600; font-size: 13px; }
        .zx-form input[type=text], .zx-form input[type=number], .zx-form input[type=password],
        .zx-form input[type=email], .zx-form input[type=search], .zx-form select, .zx-form textarea {
            border: 1px solid var(--line); border-radius: 8px; padding: 9px 12px; font-size: 13px; width: 100%;
            background: var(--surface); color: var(--ink); font-family: inherit; }
        .zx-form input:focus, .zx-form select:focus, .zx-form textarea:focus {
            outline: none; border-color: var(--brand); box-shadow: 0 0 0 3px var(--brand-soft); }
        .zx-form .hint { color: var(--ink-3); font-size: 12px; }

        /* Modal dialogs (add-connection forms) */
        dialog.zx-modal { border: none; border-radius: 14px; padding: 0; width: 960px; max-width: 95vw;
            box-shadow: 0 20px 60px rgba(16,24,40,.25); background: var(--surface); color: var(--ink); }
        dialog.zx-modal::backdrop { background: rgba(15,23,42,.5); }
        .zx-modal .m-head { padding: 18px 22px; border-bottom: 1px solid var(--line); font-weight: 700;
            font-size: 17px; display: flex; justify-content: space-between; align-items: center; }
        .zx-modal .m-head button { background: none; border: none; font-size: 20px; color: var(--ink-3); cursor: pointer; }
        .zx-modal .m-body { padding: 10px 22px 22px; display: grid; grid-template-columns: 1fr 1fr; gap: 0 32px; }
        @media (max-width: 900px) { .zx-modal .m-body { grid-template-columns: 1fr; } }
        .zx-modal .m-foot { padding: 14px 22px; border-top: 1px solid var(--line); background: var(--surface-2);
            display: flex; justify-content: flex-end; gap: 8px; }
        .zx-modal label.f { display: block; font-weight: 700; margin: 14px 0 6px; font-size: 13px; }
        .zx-modal .req { color: var(--red); }
        .zx-modal .hint2 { color: var(--ink-3); font-size: 12px; margin: 5px 0 0; }
        .zx-modal .pair { display: flex; gap: 10px; }
        .zx-modal .pair > * { flex: 1; }

        .zx-footer { display: flex; justify-content: space-between; color: var(--ink-3);
            padding: 28px 2px 12px; font-size: 13px; }

        .flash-ok { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; border-radius: 10px;
            padding: 12px 16px; margin-bottom: 18px; font-weight: 500; }
        /* Full-screen pages (chat): no sidebar, no page chrome. */
        body.zx-bare .sidebar, body.zx-bare .page-title, body.zx-bare .breadcrumb,
        body.zx-bare .zx-footer { display: none; }
        body.zx-bare .main { margin-left: 0; }
        body.zx-bare .zx-content { padding: 10px; }

        .flash-err { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 10px;
            padding: 12px 16px; margin-bottom: 18px; font-weight: 500; }
    </style>
    @stack('styles')
</head>
<body class="@hasSection('bare') zx-bare @endif">
@php($zxUser = auth()->user())
<div class="zx-frame">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            @if (!empty($zxSettings['panel_logo_url']))
                <img src="{{ $zxSettings['panel_logo_url'] }}" alt="{{ $zxSettings['site_name'] ?? 'ZENIX SMS' }}">
            @else
                <span class="mark">{{ mb_substr($zxSettings['short_name'] ?? 'ZENIX', 0, 1) }}</span>
                <span class="word">{{ $zxSettings['short_name'] ?? 'ZENIX' }}<span>SMS</span></span>
            @endif
        </a>
        <nav>
            <div class="nav-label">MAIN</div>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <x-icon name="dashboard" class="icon" />Dashboard</a>
            @if ($zxUser->hasRole('agent', 'manager', 'admin'))
                <a href="{{ route('cli-search.index') }}" class="{{ request()->routeIs('cli-search.*') ? 'active' : '' }}">
                    <x-icon name="search" class="icon" />CLI Search</a>
            @endif
            <a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.*') ? 'active' : '' }}">
                <x-icon name="chat" class="icon" />Chat</a>
            @if ($zxUser->isAdmin())
                <div class="grp {{ request()->routeIs('admin.sms.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon name="assessment" class="icon" />SMS Module</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.sms.details') }}" class="{{ request()->routeIs('admin.sms.details') ? 'active' : '' }}">SMS Details Stats</a>
                        <a href="{{ route('admin.sms.summary') }}" class="{{ request()->routeIs('admin.sms.summary') ? 'active' : '' }}">Summary SMS Reports</a>
                        <a href="{{ route('admin.sms.agent-stats') }}" class="{{ request()->routeIs('admin.sms.agent-stats') ? 'active' : '' }}">Agent SMS Stats</a>
                        <a href="{{ route('admin.sms.range-stats') }}" class="{{ request()->routeIs('admin.sms.range-stats') ? 'active' : '' }}">Range SMS Stats</a>
                        <a href="{{ route('admin.sms.failed') }}" class="{{ request()->routeIs('admin.sms.failed') ? 'active' : '' }}">Failed SMS Stats</a>
                    </div>
                </div>
            @endif
            <div class="grp {{ request()->routeIs('admin.pool.*', 'numbers.*', 'admin.ranges.*', 'allocate.*', 'unassign.*', 'admin.cli-lists.*', 'my-sms.*') ? 'open' : '' }}">
                <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon name="mail" class="icon" />IPRN SMS Module</a>
                <div class="grp-items">
                    @if ($zxUser->isAdmin())
                        <a href="{{ route('admin.pool.index') }}" class="{{ request()->routeIs('admin.pool.*') ? 'active' : '' }}">Number Pool</a>
                    @endif
                    <a href="{{ route('numbers.index') }}" class="{{ request()->routeIs('numbers.*') ? 'active' : '' }}">My Numbers</a>
                    @if ($zxUser->isAdmin())
                        <a href="{{ route('admin.ranges.index') }}" class="{{ request()->routeIs('admin.ranges.*') ? 'active' : '' }}">Number Range</a>
                    @endif
                    @if ($zxUser->hasRole('manager', 'admin'))
                        <a href="{{ route('allocate.index') }}" class="{{ request()->routeIs('allocate.*') ? 'active' : '' }}">Allocate Numbers</a>
                        <a href="{{ route('unassign.index') }}" class="{{ request()->routeIs('unassign.*') ? 'active' : '' }}">Unassign Numbers</a>
                    @endif
                    @if ($zxUser->hasRole('agent'))
                        <a href="{{ route('request-numbers.index') }}" class="{{ request()->routeIs('request-numbers.*') ? 'active' : '' }}">Request Numbers</a>
                    @endif
                    @if ($zxUser->hasRole('agent', 'manager', 'client'))
                        <a href="{{ route('my-sms.index') }}" class="{{ request()->routeIs('my-sms.*') ? 'active' : '' }}">My SMS</a>
                    @endif
                    @if ($zxUser->isAdmin())
                        <a href="{{ route('admin.cli-lists.index') }}" class="{{ request()->routeIs('admin.cli-lists.*') ? 'active' : '' }}">CLI Limits</a>
                    @endif
                </div>
            </div>
            @if ($zxUser->isAdmin())
                <div class="grp {{ request()->routeIs('admin.managers.*', 'admin.agents.*', 'admin.performance.*', 'admin.test-accounts.*', 'admin.clients.*', 'admin.whatsapp.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon name="people" class="icon" />Account Management</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.managers.index') }}" class="{{ request()->routeIs('admin.managers.*') ? 'active' : '' }}">Manage Manager</a>
                        <a href="{{ route('admin.agents.index') }}" class="{{ request()->routeIs('admin.agents.*') ? 'active' : '' }}">Manage Agent</a>
                        <a href="{{ route('admin.performance.index') }}" class="{{ request()->routeIs('admin.performance.*') ? 'active' : '' }}">Agent Performance</a>
                        <a href="{{ route('admin.test-accounts.index') }}" class="{{ request()->routeIs('admin.test-accounts.*') ? 'active' : '' }}">Test Account Management</a>
                        <a href="{{ route('admin.clients.index') }}" class="{{ request()->routeIs('admin.clients.*') ? 'active' : '' }}">Client Accounts</a>
                        <a href="{{ route('admin.whatsapp.index') }}" class="{{ request()->routeIs('admin.whatsapp.index') ? 'active' : '' }}">Manage WhatsApp Bot</a>
                        <a href="{{ route('admin.whatsapp.control') }}" class="{{ request()->routeIs('admin.whatsapp.control') ? 'active' : '' }}">Bot Control</a>
                    </div>
                </div>
                <div class="grp {{ request()->routeIs('admin.smpp.*', 'admin.crapi.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon name="antenna" class="icon" />SMPP Module</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.smpp.index') }}" class="{{ request()->routeIs('admin.smpp.index') ? 'active' : '' }}">SMPP Receive</a>
                        <a href="{{ route('admin.smpp.send') }}" class="{{ request()->routeIs('admin.smpp.send') ? 'active' : '' }}">SMPP Send</a>
                        <a href="{{ route('admin.crapi.index') }}" class="{{ request()->routeIs('admin.crapi.*') ? 'active' : '' }}">CR API Connection</a>
                    </div>
                </div>
                <div class="grp {{ request()->routeIs('admin.http-receive.*', 'admin.http-send.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon name="language" class="icon" />HTTP Module</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.http-receive.index') }}" class="{{ request()->routeIs('admin.http-receive.*') ? 'active' : '' }}">HTTP Receive</a>
                        <a href="{{ route('admin.http-send.index') }}" class="{{ request()->routeIs('admin.http-send.*') ? 'active' : '' }}">HTTP Send</a>
                    </div>
                </div>
            @endif
            <div class="nav-label">STATS &amp; FINANCE</div>
            @if ($zxUser->isAdmin())
                <div class="grp {{ request()->routeIs('admin.credit-notes.*', 'admin.payment-requests.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><x-icon name="receipt" class="icon" />Billing</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.credit-notes.index') }}" class="{{ request()->routeIs('admin.credit-notes.*') ? 'active' : '' }}">Credit Notes</a>
                        <a href="{{ route('admin.payment-requests.index') }}" class="{{ request()->routeIs('admin.payment-requests.*') ? 'active' : '' }}">Payment Requests</a>
                    </div>
                </div>
                <a href="{{ route('admin.news.index') }}" class="{{ request()->routeIs('admin.news.*') ? 'active' : '' }}">
                    <x-icon name="article" class="icon" />News &amp; Updates</a>
                <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <x-icon name="settings" class="icon" />Settings</a>
            @endif
            @if ($zxUser->hasRole('agent', 'manager'))
                <a href="{{ route('payouts.index') }}" class="{{ request()->routeIs('payouts.*') ? 'active' : '' }}">
                    <x-icon name="payments" class="icon" />Request Payout</a>
            @endif
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <x-icon name="person" class="icon" />Profile</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="logo">
                @if (!empty($zxSettings['panel_logo_url']))
                    <img src="{{ $zxSettings['panel_logo_url'] }}" alt="{{ $zxSettings['site_name'] ?? 'ZENIX SMS' }}" style="max-height:34px;vertical-align:middle">
                @else
                    {{ $zxSettings['site_name'] ?? 'ZENIX SMS' }}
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
                <span>{{ $zxSettings['site_name'] ?? 'ZENIX SMS' }} &mdash; {{ $zxSettings['footer_text'] ?? 'IPRN Billing & SMS Platform' }}</span>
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
