@extends('layouts.zenix')

@section('title', 'Chat')
@section('bare', '1')

@push('styles')
<style>
    .chat { display: grid; grid-template-columns: 370px 1fr; gap: 10px; height: calc(100vh - 94px); }
    .chat .col { background: var(--surface); border: 1px solid var(--line); border-radius: 12px;
        box-shadow: var(--shadow); display: flex; flex-direction: column; min-height: 0; overflow: hidden; }

    /* Room list */
    .c-top { display: flex; align-items: center; gap: 10px; padding: 12px; }
    .c-top .back { border: 1px solid var(--line); border-radius: 8px; padding: 5px 10px; font-size: 12px; color: var(--ink-2); }
    .c-top h2 { margin: 0; font-size: 15px; letter-spacing: .02em; flex: 1; }
    .c-top button { border: 1px solid var(--line); background: var(--surface); border-radius: 8px;
        padding: 5px 10px; font-size: 12px; color: var(--ink-2); cursor: pointer; }
    .c-notify { margin: 0 10px 10px; background: var(--brand-fill); color: #fff; border: 0; border-radius: 8px;
        padding: 11px; font-weight: 600; cursor: pointer; }
    .c-search { display: flex; gap: 8px; padding: 0 12px 10px; }
    .c-search input { flex: 1; border: 1px solid var(--line); border-radius: 8px; padding: 9px 12px;
        background: var(--surface); color: var(--ink); }
    .c-chips { display: flex; gap: 6px; padding: 0 12px 10px; }
    .c-chips button { border: 0; border-radius: 999px; padding: 5px 12px; background: var(--surface-2);
        color: var(--ink-2); font-size: 13px; cursor: pointer; }
    .c-chips button.on { background: var(--brand-soft); color: var(--brand); font-weight: 600; }
    .c-list { overflow-y: auto; flex: 1; }
    .c-room { display: flex; gap: 12px; padding: 12px; align-items: center; border-bottom: 1px solid var(--line); }
    .c-room:hover { background: var(--surface-2); }
    .c-room.on { background: var(--brand-soft); }
    .c-av { width: 46px; height: 46px; border-radius: 50%; flex: none; display: grid; place-items: center;
        color: #fff; font-weight: 700; font-size: 16px; }
    .c-av.sys { background: var(--brand-soft); color: var(--brand); font-size: 20px; }
    .c-meta { flex: 1; min-width: 0; }
    .c-meta .r1 { display: flex; justify-content: space-between; gap: 8px; }
    .c-meta .nm { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .c-meta .tm { font-size: 12px; color: var(--ink-3); flex: none; }
    .c-meta .r2 { display: flex; justify-content: space-between; gap: 8px; margin-top: 3px; }
    .c-meta .pv { font-size: 13px; color: var(--ink-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .c-tag { font-size: 10px; border: 1px solid var(--line); border-radius: 999px; padding: 1px 7px;
        color: var(--ink-3); margin-left: 6px; font-weight: 500; }
    .c-unread { background: var(--green); color: #fff; border-radius: 999px; font-size: 11px; font-weight: 700;
        min-width: 20px; height: 20px; display: grid; place-items: center; padding: 0 6px; flex: none; }
    .c-sec { font-size: 11px; letter-spacing: .1em; color: var(--ink-3); font-weight: 700; padding: 14px 12px 6px; }

    /* Conversation */
    .c-head { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-bottom: 1px solid var(--line); }
    .c-head .c-av { width: 40px; height: 40px; font-size: 14px; }
    .c-head .ttl { flex: 1; font-weight: 700; font-size: 16px; }
    .c-head form { display: inline; }
    .c-head .act { display: inline-flex; align-items: center; gap: 5px; border: 1px solid var(--line); background: var(--surface); border-radius: 8px; padding: 6px 10px;
        font-size: 12px; color: var(--ink-2); cursor: pointer; }
    .c-head .act.on { background: var(--brand-soft); color: var(--brand); border-color: transparent; font-weight: 600; }
    .c-body { flex: 1; overflow-y: auto; padding: 18px 22px; display: flex; flex-direction: column; gap: 6px;
        background-color: var(--surface-2);
        background-image: radial-gradient(var(--line) 1px, transparent 1px); background-size: 18px 18px; }
    .c-day { align-self: center; background: var(--surface); color: var(--ink-3); font-size: 12px;
        border-radius: 999px; padding: 4px 12px; margin: 8px 0; box-shadow: var(--shadow); }
    .c-msg { max-width: 64%; padding: 8px 12px 6px; border-radius: 12px; box-shadow: var(--shadow);
        background: var(--surface); align-self: flex-start; overflow-wrap: anywhere; }
    .c-msg .tx { white-space: pre-wrap; }
    .c-msg.mine { align-self: flex-end; background: var(--brand-fill); color: #fff; }
    .c-msg.sys { align-self: center; background: #fff7d6; color: #6b5400; font-size: 13px; }
    .c-msg .au { font-size: 12px; font-weight: 700; color: var(--brand); margin-bottom: 2px; }
    .c-msg .at { font-size: 10px; opacity: .65; text-align: right; margin-top: 2px; }
    .c-empty-note { align-self: center; background: var(--surface); color: var(--ink-3); border-radius: 999px;
        padding: 6px 14px; font-size: 13px; }
    .c-foot { border-top: 1px solid var(--line); padding: 10px 14px; }
    .c-foot form { display: flex; gap: 10px; }
    .c-foot textarea { flex: 1; resize: none; border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px;
        font-family: inherit; font-size: 14px; height: 44px; background: var(--surface); color: var(--ink); }
    .c-foot .note { text-align: center; color: var(--ink-3); font-size: 13px; }
    .c-blank { flex: 1; display: grid; place-items: center; color: var(--ink-3);
        background-color: var(--surface-2);
        background-image: radial-gradient(var(--line) 1px, transparent 1px); background-size: 18px 18px; }
    .c-lock { background: var(--surface); border-radius: 14px; padding: 24px 28px; text-align: center;
        box-shadow: 0 10px 30px rgba(16,24,40,.12); max-width: 380px; }
    .c-lock .ic { width: 48px; height: 48px; border-radius: 50%; background: var(--brand-soft); color: var(--brand);
        display: grid; place-items: center; margin: 0 auto 10px; font-size: 20px; }
    .c-lock h3 { margin: 0 0 6px; font-size: 16px; }
    .c-lock p { margin: 0 0 14px; color: var(--ink-3); font-size: 13px; }
    .c-lock form { display: flex; gap: 8px; justify-content: center; }
    .c-lock input { width: 140px; text-align: center; letter-spacing: .3em; border: 1px solid var(--line);
        border-radius: 8px; padding: 8px; background: var(--surface); color: var(--ink); }

    .c-back { display: none; }
    @media (max-width: 1024px) {
        .chat { grid-template-columns: 280px 1fr; height: calc(100dvh - 150px); }
    }
    /* Phone: one pane at a time. The list is the default; an opened room shows only the thread. */
    @media (max-width: 640px) {
        .chat { grid-template-columns: 1fr; height: calc(100dvh - 120px); }
        .chat.in-list > .col:last-child, .chat.in-room > .col:first-child { display: none; }
        /* Back, avatar and title fill the first row; the room actions wrap onto the next. */
        .c-head { flex-wrap: wrap; gap: 8px 10px; }
        .c-head .ttl { flex: 1 0 calc(100% - 104px); }
        .c-back { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px;
            border-radius: 8px; border: 1px solid var(--line); color: var(--ink-2); font-size: 18px; text-decoration: none; flex: none; }
    }
</style>
@endpush

@php
    $palette = ['#0f766e', '#7c3aed', '#9d174d', '#15803d', '#c2410c', '#1d4ed8', '#b45309', '#be123c'];
    $avatar = fn (string $name) => $palette[crc32($name) % count($palette)];
    $initials = fn (string $name) => strtoupper(collect(preg_split('/[\s_\-]+/', $name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->join('')) ?: '?';
    $isOwner = $current && $current->owner_id === $user->id;
    $mayPost = $current && $current->mayPost($user);
@endphp

@section('content')
<div class="chat {{ request()->filled('room') ? 'in-room' : 'in-list' }}">
    <section class="col">
        <div class="c-top">
            <a href="{{ route('dashboard') }}" class="back">&larr; Panel</a>
            <h2>{{ $user->hasRole('agent', 'manager', 'admin') ? 'CLIENTS' : 'CHAT' }}</h2>
            <button type="button" onclick="document.getElementById('chatSettings').showModal()">Settings</button>
        </div>
        <button type="button" class="c-notify" id="notifyBtn" onclick="zxNotify()">Turn on notifications</button>
        <div class="c-search">
            <input type="search" id="roomSearch" placeholder="Search clients or messages" oninput="zxRoomFilter()">
        </div>
        <div class="c-chips">
            <button type="button" class="on" data-f="all" onclick="zxChip(this)">All</button>
            <button type="button" data-f="unread" onclick="zxChip(this)">Unread</button>
        </div>

        <div class="c-list" id="roomList">
            @foreach ($rooms as $r)
                <a href="{{ route('chat.index', ['room' => $r->id]) }}" class="c-room {{ $current?->id === $r->id ? 'on' : '' }}"
                   data-room="{{ $r->id }}" data-unread="{{ $r->unread }}"
                   data-search="{{ mb_strtolower($r->label . ' ' . ($r->locked_for_me ? '' : ($r->last?->body ?? ''))) }}">
                    @if ($r->is_upline)
                        <span class="c-av sys"><x-icon name="headset" size="22" /></span>
                    @elseif ($r->kind === \App\Models\ChatRoom::BROADCAST)
                        <span class="c-av sys"><x-icon name="people" size="22" /></span>
                    @else
                        <span class="c-av" style="background: {{ $avatar($r->label) }}">{{ $initials($r->label) }}</span>
                    @endif
                    <span class="c-meta">
                        <span class="r1">
                            <span class="nm">
                                {{ $r->is_upline ? ($zxSettings['short_name'] ?? $zxSettings['site_name'] ?? 'ODIN SMS') : $r->label }}
                                @if ($r->locked_for_me)<x-icon name="lock" size="13" style="vertical-align:-2px;color:var(--ink-3)" />@endif
                                @if ($r->kind === \App\Models\ChatRoom::BROADCAST)<span class="c-tag">announcements only</span>@endif
                            </span>
                            @if ($r->last)
                                <span class="tm" data-ts="{{ $r->last->created_at->toIso8601String() }}">{{ $r->last->created_at->isToday() ? $r->last->created_at->format('H:i') : ($r->last->created_at->isYesterday() ? 'Yesterday' : $r->last->created_at->format('l')) }}</span>
                            @endif
                        </span>
                        <span class="r2">
                            <span class="pv">
                                @if ($r->locked_for_me)
                                    Locked
                                @elseif ($r->last)
                                    {{ $r->last->body }}
                                @elseif ($r->is_upline)
                                    Your conversation with the panel
                                @elseif ($r->kind === \App\Models\ChatRoom::BROADCAST)
                                    {{ $r->owner_id === $user->id ? 'One room for every client of yours' : 'Announcements from your agent' }}
                                @else
                                    No messages yet
                                @endif
                            </span>
                            @if ($r->unread > 0 && ! $r->locked_for_me)
                                <span class="c-unread" data-unread-badge>{{ $r->unread }}</span>
                            @endif
                        </span>
                    </span>
                </a>
            @endforeach

            @if ($contacts->isNotEmpty())
                <div class="c-sec">START A CONVERSATION</div>
                @foreach ($contacts as $c)
                    @php $label = $c->chat_name ?: $c->username; @endphp
                    <form method="POST" action="{{ route('chat.start', $c) }}" class="c-room" style="margin:0;cursor:pointer"
                          data-unread="0" data-search="{{ mb_strtolower($label) }}" onclick="this.submit()">
                        @csrf
                        <span class="c-av" style="background: {{ $avatar($label) }}">{{ $initials($label) }}</span>
                        <span class="c-meta">
                            <span class="r1"><span class="nm">{{ $label }}</span><span class="tm">{{ $c->role }}</span></span>
                            <span class="r2"><span class="pv">Tap to start chatting</span></span>
                        </span>
                    </form>
                @endforeach
            @endif
        </div>
    </section>

    <section class="col">
        @if (! $current)
            <div class="c-blank"><div class="c-empty-note">Pick a conversation on the left.</div></div>
        @else
            <div class="c-head">
                <a href="{{ route('chat.index') }}" class="c-back" aria-label="Back to conversations">&larr;</a>
                @if ($current->is_upline)
                    <span class="c-av sys"><x-icon name="headset" size="22" /></span>
                @elseif ($current->kind === \App\Models\ChatRoom::BROADCAST)
                    <span class="c-av sys"><x-icon name="people" size="22" /></span>
                @else
                    <span class="c-av" style="background: {{ $avatar($current->label) }}">{{ $initials($current->label) }}</span>
                @endif
                <span class="ttl">{{ $current->is_upline ? ($zxSettings['short_name'] ?? $zxSettings['site_name'] ?? 'ODIN SMS') : $current->label }}</span>

                @if ($isOwner)
                    <form method="POST" action="{{ route('chat.replies', $current) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="open" value="1">
                        <button class="act {{ $current->replies_open ? 'on' : '' }}">Open to replies</button>
                    </form>
                    <form method="POST" action="{{ route('chat.replies', $current) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="open" value="0">
                        <button class="act {{ $current->replies_open ? '' : 'on' }}">Pause replies</button>
                    </form>
                @endif

                @if (! $current->locked_for_me)
                    <form method="POST" action="{{ route('chat.lock', $current) }}">
                        @csrf
                        <button class="act" title="Lock so others using this account cannot read it"><x-icon name="lock" size="15" style="vertical-align:-3px" /> Lock</button>
                    </form>
                @elseif (! $locked)
                    <button type="button" class="act" onclick="document.getElementById('unlockForGood').showModal()"><x-icon name="lock" size="15" style="vertical-align:-3px" /> Remove lock</button>
                @endif
            </div>

            @if ($locked)
                <div class="c-blank">
                    <div class="c-lock">
                        <div class="ic"><x-icon name="lock" size="22" /></div>
                        <h3>This conversation is locked</h3>
                        <p>You locked it so people using your account cannot read it. Enter your PIN to open it for a few minutes.</p>
                        <form method="POST" action="{{ route('chat.unlock', $current) }}">
                            @csrf
                            <input type="password" name="pin" inputmode="numeric" placeholder="Your PIN" autocomplete="off" required>
                            <button class="zx-btn blue">Unlock</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="c-body" id="chatBody" data-room="{{ $current->id }}" data-last="{{ $messages->last()?->id ?? 0 }}"
                     data-poll="{{ route('chat.poll', $current) }}">
                    @php $day = null; @endphp
                    @forelse ($messages as $m)
                        @if ($day !== $m->created_at->utc()->format('Y-m-d'))
                            @php $day = $m->created_at->utc()->format('Y-m-d'); @endphp
                            <div class="c-day" data-day="{{ $day }}">{{ $m->created_at->isToday() ? 'Today' : $m->created_at->format('j M Y') }}</div>
                        @endif
                        <div class="c-msg {{ $m->is_system ? 'sys' : ($m->sender_id === $user->id ? 'mine' : '') }}" data-mid="{{ $m->id }}" data-ts="{{ $m->created_at->toIso8601String() }}">
                            @if (! $m->is_system && $m->sender_id !== $user->id && $current->kind === \App\Models\ChatRoom::BROADCAST)
                                <div class="au">{{ $m->sender?->chat_name ?: $m->sender?->username }}</div>
                            @endif
                            <span class="tx">{{ $m->body }}</span>
                            <div class="at">{{ $m->created_at->utc()->format('H:i') }}</div>
                        </div>
                    @empty
                        <div class="c-empty-note" id="emptyNote">No messages yet. Say hello.</div>
                    @endforelse
                </div>

                <div class="c-foot">
                    @if ($isOwner && ! $user->chat_name && ! $user->isAdmin())
                        <div class="note">Pick a chat name before you write to clients. They see it instead of your username.
                            <button type="button" class="zx-btn gray" style="padding:4px 10px;margin-left:6px"
                                    onclick="document.getElementById('chatSettings').showModal()">Set it up</button></div>
                    @elseif ($mayPost)
                        <form id="sendForm" method="POST" action="{{ route('chat.send', $current) }}">
                            @csrf
                            <textarea name="body" id="sendBody" placeholder="Type a message" maxlength="2000" required></textarea>
                            <button class="zx-btn blue">Send</button>
                        </form>
                    @elseif ($current->kind === \App\Models\ChatRoom::BROADCAST)
                        <div class="note">Announcements only. Reply to your agent in your own conversation.</div>
                    @else
                        <div class="note">Replies are paused in this conversation.</div>
                    @endif
                </div>
            @endif
        @endif
    </section>
</div>

<dialog class="zx-modal" id="chatSettings" style="width:480px">
    <form method="POST" action="{{ route('chat.settings') }}" class="zx-form">
        @csrf @method('PUT')
        <div class="m-head">Chat settings <button type="button" onclick="this.closest('dialog').close()">&times;</button></div>
        <div style="padding:6px 22px 18px">
            <label class="f" for="chat_name" style="display:block;margin:14px 0 6px">Chat name</label>
            <input type="text" id="chat_name" name="chat_name" maxlength="40" value="{{ $user->chat_name }}" placeholder="What your clients see">
            <p class="hint">Clients see this instead of your username.</p>

            <label class="f" style="display:block;margin:14px 0 6px">{{ $user->chat_pin_hash ? 'New PIN' : 'PIN' }} (4&ndash;8 digits)</label>
            <input type="password" name="pin" inputmode="numeric" autocomplete="new-password" placeholder="Leave blank to keep">
            <input type="password" name="pin_confirmation" inputmode="numeric" autocomplete="new-password" placeholder="Repeat the PIN" style="margin-top:8px">
            @if ($user->chat_pin_hash)
                <input type="password" name="current_pin" inputmode="numeric" autocomplete="off" placeholder="Current PIN (to change it)" style="margin-top:8px">
            @endif
            <p class="hint">Used to lock conversations from anyone else who uses this account.</p>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="zx-btn blue">Save</button>
        </div>
    </form>
</dialog>

@if ($current)
<dialog class="zx-modal" id="unlockForGood" style="width:420px">
    <form method="POST" action="{{ route('chat.unlock-for-good', $current) }}" class="zx-form">
        @csrf
        <div class="m-head">Remove the lock <button type="button" onclick="this.closest('dialog').close()">&times;</button></div>
        <div style="padding:14px 22px 18px">
            <p class="hint" style="margin-top:0">Anyone using this account will be able to read this conversation again.</p>
            <input type="password" name="pin" inputmode="numeric" autocomplete="off" placeholder="Your PIN" required>
        </div>
        <div class="m-foot">
            <button type="button" class="zx-btn gray" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="zx-btn red">Remove lock</button>
        </div>
    </form>
</dialog>
@endif

<script>
(() => {
    const body = document.getElementById('chatBody');
    const form = document.getElementById('sendForm');
    const csrf = document.querySelector('#sendForm input[name=_token], form input[name=_token]')?.value;

    if (body) body.scrollTop = body.scrollHeight;

    // Times arrive as ISO stamps and are shown in the viewer's own timezone.
    const hm = d => d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });
    const dayKey = d => d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
    const ago = n => { const d = new Date(); d.setDate(d.getDate() - n); return dayKey(d); };
    const dayLabel = d => dayKey(d) === ago(0) ? 'Today' : dayKey(d) === ago(1) ? 'Yesterday'
        : d.toLocaleDateString([], { day: 'numeric', month: 'short', year: 'numeric' });
    const listLabel = d => dayKey(d) === ago(0) ? hm(d) : dayKey(d) === ago(1) ? 'Yesterday'
        : (Date.now() - d < 6 * 864e5 ? d.toLocaleDateString([], { weekday: 'long' }) : d.toLocaleDateString());

    function localTimes() {
        document.querySelectorAll('.c-room .tm[data-ts]').forEach(t => t.textContent = listLabel(new Date(t.dataset.ts)));
        if (!body) return;
        body.querySelectorAll('.c-day').forEach(d => d.remove());
        let prev = null;
        body.querySelectorAll('.c-msg[data-ts]').forEach(el => {
            const d = new Date(el.dataset.ts);
            el.querySelector('.at').textContent = hm(d);
            if (dayKey(d) !== prev) {
                const sep = document.createElement('div');
                sep.className = 'c-day'; sep.textContent = dayLabel(d);
                el.before(sep);
                prev = dayKey(d);
            }
        });
    }

    function roomTime(ts) {
        const r1 = document.querySelector('.c-room[data-room="' + body.dataset.room + '"] .r1');
        if (!r1) return;
        let tm = r1.querySelector('.tm');
        if (!tm) { tm = document.createElement('span'); tm.className = 'tm'; r1.appendChild(tm); }
        tm.dataset.ts = ts;
        tm.textContent = listLabel(new Date(ts));
    }

    function bubble(m) {
        document.getElementById('emptyNote')?.remove();
        const el = document.createElement('div');
        el.className = 'c-msg' + (m.system ? ' sys' : (m.mine ? ' mine' : ''));
        el.dataset.mid = m.id;
        el.dataset.ts = m.ts;
        const tx = document.createElement('span');
        tx.className = 'tx';
        tx.textContent = m.body;   // textContent, never innerHTML: bodies are user input
        const at = document.createElement('div');
        at.className = 'at';
        el.append(tx, at);
        body.appendChild(el);
        body.dataset.last = m.id;
        roomTime(m.ts);
        const pv = document.querySelector('.c-room[data-room="' + body.dataset.room + '"] .pv');
        if (pv && !m.system) pv.textContent = m.body;
        localTimes();
    }

    localTimes();

    async function poll() {
        if (!body || document.hidden) return;
        try {
            const r = await fetch(body.dataset.poll + '?after=' + body.dataset.last, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const data = await r.json();
            if (data.locked) return location.reload();
            const nearBottom = body.scrollHeight - body.scrollTop - body.clientHeight < 80;
            data.messages.forEach(m => {
                if (body.querySelector('[data-mid="' + m.id + '"]')) return;
                bubble(m);
                if (!m.mine && document.visibilityState !== 'visible' && Notification?.permission === 'granted') {
                    new Notification(m.author, { body: m.body });
                }
            });
            if (nearBottom) body.scrollTop = body.scrollHeight;
            // Refresh unread badges for the other rooms.
            document.querySelectorAll('.c-room[data-room]').forEach(a => {
                const n = data.unread?.[a.dataset.room] || 0;
                a.dataset.unread = n;
                let b = a.querySelector('[data-unread-badge]');
                if (n && a.dataset.room !== body.dataset.room) {
                    if (!b) { b = document.createElement('span'); b.className = 'c-unread'; b.dataset.unreadBadge = '';
                        a.querySelector('.r2').appendChild(b); }
                    b.textContent = n;
                } else b?.remove();
            });
        } catch (e) { /* offline for a moment: the next tick retries */ }
    }
    setInterval(poll, 3000);

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const ta = document.getElementById('sendBody');
        const text = ta.value.trim();
        if (!text) return;
        ta.disabled = true;
        try {
            const r = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ body: text }),
            });
            if (r.ok) {
                const m = await r.json();
                bubble(m);
                ta.value = '';
                body.scrollTop = body.scrollHeight;
            } else {
                const err = await r.json().catch(() => ({}));
                alert(err.message || 'Message not sent.');
            }
        } finally { ta.disabled = false; ta.focus(); }
    });

    document.getElementById('sendBody')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
    });

    const btn = document.getElementById('notifyBtn');
    if (!('Notification' in window) || Notification.permission === 'granted') btn?.remove();

    window.zxNotify = async () => {
        if (!('Notification' in window)) return;
        if (await Notification.requestPermission() === 'granted') btn?.remove();
    };

    let chip = 'all';
    window.zxChip = (el) => {
        document.querySelectorAll('.c-chips button').forEach(b => b.classList.toggle('on', b === el));
        chip = el.dataset.f;
        zxRoomFilter();
    };
    window.zxRoomFilter = () => {
        const q = document.getElementById('roomSearch').value.toLowerCase();
        document.querySelectorAll('#roomList .c-room').forEach(r => {
            const hit = r.dataset.search.includes(q) && (chip === 'all' || +r.dataset.unread > 0);
            r.style.display = hit ? '' : 'none';
        });
    };
})();
</script>
@endsection
