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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: #e8edf2; font-size: 14px; color: #333; }
        .zx-frame a { text-decoration: none; color: inherit; }

        /* Fixed sidebar: stays put while the content scrolls */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 250px; overflow-y: auto;
            background: #16486e; color: #cfe2f1; z-index: 10; }
        .sidebar .welcome { background: #f4f6f8; color: #333; text-align: center; padding: 16px 10px; }
        .sidebar .welcome .who { font-weight: 600; }
        .sidebar .welcome .panel-name { font-weight: 700; margin: 2px 0; }
        .sidebar .welcome .clock { font-size: 12px; color: #666; }
        .sidebar .welcome .token { font-size: 11px; color: #777; font-family: Consolas, monospace;
            margin-top: 6px; word-break: break-all; }
        .sidebar nav a { display: block; padding: 13px 18px; font-weight: 600;
            font-size: 13px; text-transform: uppercase; color: #e8f1f8; border-bottom: 1px solid #113a5a;
            cursor: pointer; position: relative; }
        .sidebar nav .grp-head::after { content: "\2935"; position: absolute; right: 16px; }
        .sidebar nav .grp.open > .grp-head::after { content: "\2934"; }
        .sidebar nav a.active { background: #ffffff; color: #16486e; }
        .sidebar nav a:hover:not(.active) { background: #1d5a85; }
        /* Accordion: one group open at a time, sliding open and shut */
        .sidebar nav .grp-items { max-height: 0; overflow: hidden; transition: max-height .3s ease; }
        .sidebar nav .grp.open > .grp-items { max-height: 400px; }
        .sidebar nav .grp-items a { background: #0f3553; padding-left: 36px; text-transform: none;
            font-weight: 500; }
        .sidebar nav .grp-items a.active { background: #ffffff; color: #16486e; }
        .sidebar nav .grp-items a:hover:not(.active) { background: #1d5a85; }
        .sidebar nav .icon { display: inline-block; width: 22px; }

        .main { margin-left: 250px; min-width: 0; }
        .topbar { background: linear-gradient(#2a7cc3, #1b5e9e); color: #fff; display: flex;
            justify-content: space-between; align-items: center; padding: 10px 20px; }
        .topbar .logo { font-size: 26px; font-weight: 800; font-style: italic; letter-spacing: 1px; }
        .topbar .logo span { color: #ffd700; }
        .topbar .user { display: flex; align-items: center; gap: 14px; }
        .topbar .user form button { background: none; border: 1px solid rgba(255,255,255,.6); color: #fff;
            padding: 4px 12px; border-radius: 3px; cursor: pointer; }
        .topbar .user form button:hover { background: rgba(255,255,255,.15); }

        .zx-content { padding: 18px; }
        .breadcrumb { background: #fff; border: 1px solid #d8dee4; border-radius: 3px;
            padding: 10px 16px; margin-bottom: 18px; color: #777; }
        .breadcrumb a { color: #2a7cc3; }

        /* Panels and tables, shared by the module pages */
        .panel { background: #fff; border: 1px solid #d8dee4; border-radius: 3px; margin-bottom: 18px; }
        .panel .head { background: #f4f6f8; border-bottom: 1px solid #d8dee4; padding: 12px 16px;
            font-weight: 700; text-transform: uppercase; font-size: 13px; display: flex;
            justify-content: space-between; align-items: center; }
        .panel .body { padding: 16px; }
        .panel table { width: 100%; border-collapse: collapse; }
        .panel th, .panel td { padding: 10px 16px; text-align: left; border-bottom: 1px solid #e6ebf0;
            font-size: 13px; }
        .panel th { font-weight: 700; }
        .panel tr:last-child td { border-bottom: none; }
        .panel td.num { font-weight: 600; }
        .zx-empty { padding: 16px; color: #888; }

        .badge { display: inline-block; padding: 3px 10px; border-radius: 3px; color: #fff;
            font-size: 11px; font-weight: 700; }
        .badge.delivered, .badge.online, .badge.listening, .badge.bound, .badge.enabled { background: #3f9c35; }
        .badge.rejected, .badge.error { background: #d9534f; }
        .badge.failed, .badge.stopped, .badge.disabled { background: #777; }
        .badge.mode { background: #333; }

        .zx-btn { display: inline-block; border: none; border-radius: 3px; color: #fff; cursor: pointer;
            padding: 6px 12px; font-size: 12px; font-weight: 600; }
        a.zx-btn { color: #fff; }
        .zx-btn.blue { background: #2a7cc3; }
        .zx-btn.green { background: #3f9c35; }
        .zx-btn.red { background: #d9534f; }
        .zx-btn.orange { background: #f0871f; }
        .zx-btn.gray { background: #777; }
        .zx-btn:hover { filter: brightness(1.1); }

        .code-dark { background: #22272e; color: #d8dee9; border-radius: 4px; padding: 14px 18px;
            font-family: Consolas, monospace; font-size: 13px; overflow-x: auto; white-space: pre; }
        .code-chip { background: #f6e8e8; color: #c0392b; font-family: Consolas, monospace;
            font-size: 12px; padding: 2px 8px; border-radius: 3px; }
        .info-lead { margin: 0 0 18px; color: #444; }
        .err-toggle { display: block; font-size: 11px; color: #d9534f; margin-top: 3px; }
        .err-detail { margin-top: 4px; padding: 6px 8px; background: #fae7e7; border-radius: 3px;
            font-family: Consolas, monospace; font-size: 11px; color: #a33; white-space: pre-wrap; }

        /* Simple stacked forms used by the add-connection panels */
        .zx-form .row2 { display: grid; grid-template-columns: 180px 1fr; gap: 10px; align-items: center;
            margin-bottom: 12px; max-width: 760px; }
        .zx-form label { font-weight: 600; }
        .zx-form input[type=text], .zx-form input[type=number], .zx-form input[type=password],
        .zx-form input[type=email], .zx-form select, .zx-form textarea {
            border: 1px solid #c9d2da; border-radius: 3px; padding: 7px 10px; font-size: 13px; width: 100%;
            box-sizing: border-box; background: #fff; }
        .zx-form .hint { color: #888; font-size: 12px; }

        /* Modal dialogs (add-connection forms) */
        dialog.zx-modal { border: none; border-radius: 4px; padding: 0; width: 960px; max-width: 95vw;
            box-shadow: 0 10px 40px rgba(0,0,0,.35); }
        dialog.zx-modal::backdrop { background: rgba(0,0,0,.45); }
        .zx-modal .m-head { padding: 14px 18px; border-bottom: 1px solid #e3e8ee; font-weight: 700;
            font-size: 16px; display: flex; justify-content: space-between; align-items: center; }
        .zx-modal .m-head button { background: none; border: none; font-size: 18px; color: #aaa; cursor: pointer; }
        .zx-modal .m-body { padding: 8px 18px 18px; display: grid; grid-template-columns: 1fr 1fr; gap: 0 32px; }
        @media (max-width: 900px) { .zx-modal .m-body { grid-template-columns: 1fr; } }
        .zx-modal .m-foot { padding: 12px 18px; border-top: 1px solid #e3e8ee; background: #f7f9fa;
            display: flex; justify-content: flex-end; gap: 8px; }
        .zx-modal label.f { display: block; font-weight: 700; margin: 12px 0 6px; }
        .zx-modal .req { color: #d9534f; }
        .zx-modal .hint2 { color: #888; font-size: 12px; margin: 5px 0 0; }
        .zx-modal .pair { display: flex; gap: 10px; }
        .zx-modal .pair > * { flex: 1; }

        .zx-footer { display: flex; justify-content: space-between; color: #555; padding: 24px 2px 10px; }

        .flash-ok { background: #e6f4e6; color: #2d7a2d; border: 1px solid #bfe3bf; border-radius: 3px;
            padding: 10px 14px; margin-bottom: 16px; }
        .flash-err { background: #fdecea; color: #b03a2e; border: 1px solid #f5c6cb; border-radius: 3px;
            padding: 10px 14px; margin-bottom: 16px; }
    </style>
    @stack('styles')
</head>
<body>
@php($zxUser = auth()->user())
<div class="zx-frame">
    <aside class="sidebar">
        <div class="welcome">
            <div class="who">Welcome {{ $zxUser->username }}</div>
            <div class="panel-name">{{ $zxUser->role === 'admin' ? 'Administrator' : ucfirst($zxUser->role) }} Panel</div>
            <div class="clock">{{ now()->format('Y-m-d H:i:s') }}</div>
            @if ($zxUser->api_token)
                <div class="token">API Token : {{ $zxUser->api_token }}</div>
            @endif
        </div>
        <nav>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="icon">&#128200;</span>Dashboard</a>
            @if ($zxUser->isAdmin())
                <div class="grp {{ request()->routeIs('admin.sms.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><span class="icon">&#128202;</span>SMS Module</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.sms.details') }}" class="{{ request()->routeIs('admin.sms.details') ? 'active' : '' }}">SMS Details Stats</a>
                        <a href="{{ route('admin.sms.summary') }}" class="{{ request()->routeIs('admin.sms.summary') ? 'active' : '' }}">Summary SMS Reports</a>
                        <a href="{{ route('admin.sms.agent-stats') }}" class="{{ request()->routeIs('admin.sms.agent-stats') ? 'active' : '' }}">Agent SMS Stats</a>
                        <a href="{{ route('admin.sms.range-stats') }}" class="{{ request()->routeIs('admin.sms.range-stats') ? 'active' : '' }}">Range SMS Stats</a>
                        <a href="{{ route('admin.sms.failed') }}" class="{{ request()->routeIs('admin.sms.failed') ? 'active' : '' }}">Failed SMS Stats</a>
                    </div>
                </div>
            @endif
            <div class="grp {{ request()->routeIs('admin.pool.*', 'numbers.*', 'admin.ranges.*', 'allocate.*', 'unassign.*', 'admin.cli-lists.*') ? 'open' : '' }}">
                <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><span class="icon">&#128241;</span>IPRN SMS Module</a>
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
                    @if ($zxUser->isAdmin())
                        <a href="{{ route('admin.cli-lists.index') }}" class="{{ request()->routeIs('admin.cli-lists.*') ? 'active' : '' }}">CLI Limits</a>
                    @endif
                </div>
            </div>
            @if ($zxUser->isAdmin())
                <div class="grp {{ request()->routeIs('admin.managers.*', 'admin.agents.*', 'admin.performance.*', 'admin.test-accounts.*', 'admin.clients.*', 'admin.whatsapp.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><span class="icon">&#128101;</span>Account Management</a>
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
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><span class="icon">&#128225;</span>SMPP Module</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.smpp.index') }}" class="{{ request()->routeIs('admin.smpp.index') ? 'active' : '' }}">SMPP Receive</a>
                        <a href="{{ route('admin.smpp.send') }}" class="{{ request()->routeIs('admin.smpp.send') ? 'active' : '' }}">SMPP Send</a>
                        <a href="{{ route('admin.crapi.index') }}" class="{{ request()->routeIs('admin.crapi.*') ? 'active' : '' }}">CR API Connection</a>
                    </div>
                </div>
                <div class="grp {{ request()->routeIs('admin.http-receive.*', 'admin.http-send.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><span class="icon">&#127760;</span>HTTP Module</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.http-receive.index') }}" class="{{ request()->routeIs('admin.http-receive.*') ? 'active' : '' }}">HTTP Receive</a>
                        <a href="{{ route('admin.http-send.index') }}" class="{{ request()->routeIs('admin.http-send.*') ? 'active' : '' }}">HTTP Send</a>
                    </div>
                </div>
                <div class="grp {{ request()->routeIs('admin.credit-notes.*', 'admin.payment-requests.*') ? 'open' : '' }}">
                    <a href="#" class="grp-head" onclick="zxGroup(this); return false;"><span class="icon">&#128176;</span>Billing</a>
                    <div class="grp-items">
                        <a href="{{ route('admin.credit-notes.index') }}" class="{{ request()->routeIs('admin.credit-notes.*') ? 'active' : '' }}">Credit Notes</a>
                        <a href="{{ route('admin.payment-requests.index') }}" class="{{ request()->routeIs('admin.payment-requests.*') ? 'active' : '' }}">Payment Requests</a>
                    </div>
                </div>
                <a href="{{ route('admin.news.index') }}" class="{{ request()->routeIs('admin.news.*') ? 'active' : '' }}">
                    <span class="icon">&#128240;</span>News &amp; Updates</a>
                <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <span class="icon">&#9881;</span>Settings</a>
            @endif
            @if ($zxUser->hasRole('agent', 'manager'))
                <a href="{{ route('payouts.index') }}" class="{{ request()->routeIs('payouts.*') ? 'active' : '' }}">
                    <span class="icon">&#128176;</span>Request Payout</a>
            @endif
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <span class="icon">&#128100;</span>Profile</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="logo">
                @if (!empty($zxSettings['panel_logo_url']))
                    <img src="{{ $zxSettings['panel_logo_url'] }}" alt="{{ $zxSettings['site_name'] ?? 'ZENIX SMS' }}" style="max-height:38px;vertical-align:middle">
                @else
                    ZENIX<span>SMS</span>
                @endif
            </div>
            <div class="user">
                <span>{{ $zxUser->username }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
        </header>

        <div class="zx-content">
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
</script>
</body>
</html>
