<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Panel chat along the account tree.
 *
 * Every direct room joins a user to their direct upline (parent_id, or an
 * admin for top-level accounts), and the upline is always the room's owner:
 * they decide whether replies are open. A broadcast room lets an owner post
 * one announcement to every account directly under them.
 *
 * Rooms are never offered across the tree, so chat cannot be used to reach
 * another agent's clients.
 *
 * shortcut: the page polls every few seconds instead of holding a socket,
 * upgrade to Reverb/Pusher when chat volume makes polling the busiest route.
 */
class ChatController extends Controller
{
    /** How long a correct PIN keeps a locked room open. */
    private const UNLOCK_SECONDS = 300;

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureStandingRooms($user);

        $rooms = $this->roomsFor($user);
        $current = $request->filled('room')
            ? $rooms->firstWhere('id', (int) $request->input('room'))
            : null;

        return view('chat.index', [
            'user' => $user,
            'rooms' => $rooms,
            'current' => $current,
            'locked' => $current ? $this->isLockedFor($current, $user, $request) : false,
            'messages' => $current && ! $this->isLockedFor($current, $user, $request)
                ? $this->page($current)
                : collect(),
            'contacts' => $this->contactsWithoutRoom($user, $rooms),
        ]);
    }

    /** New messages after a given id, for the polling client. */
    public function poll(Request $request, ChatRoom $room): JsonResponse
    {
        $user = $request->user();
        abort_unless($room->includes($user), 404);

        if ($this->isLockedFor($room, $user, $request)) {
            return response()->json(['locked' => true, 'messages' => []]);
        }

        $messages = $room->messages()
            ->with('sender:id,username,chat_name')
            ->where('id', '>', (int) $request->input('after', 0))
            ->orderBy('id')
            ->limit(200)
            ->get();

        $this->markRead($room, $user, $messages->max('id'));

        return response()->json([
            'locked' => false,
            'messages' => $messages->map(fn (ChatMessage $m) => $this->present($m, $user)),
            'unread' => $this->unreadCounts($user),
        ]);
    }

    public function send(Request $request, ChatRoom $room): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($room->includes($user), 404);
        abort_unless($room->mayPost($user), 403, 'Replies are paused in this conversation.');
        abort_if($this->isLockedFor($room, $user, $request), 423, 'Unlock the conversation first.');

        // Clients see the chat name instead of the username, so a writer to
        // an audience must have one set first, as on the reference panel.
        abort_if(
            $room->owner_id === $user->id && ! $user->chat_name && $user->role !== 'admin',
            422,
            'Pick a chat name before you write to clients.'
        );

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = DB::transaction(function () use ($room, $user, $data) {
            $message = $room->messages()->create(['sender_id' => $user->id, 'body' => trim($data['body'])]);
            $room->forceFill(['last_message_at' => $message->created_at])->save();

            return $message;
        });

        $this->markRead($room, $user, $message->id);

        if ($request->expectsJson()) {
            return response()->json($this->present($message->load('sender:id,username,chat_name'), $user), 201);
        }

        return redirect()->route('chat.index', ['room' => $room->id]);
    }

    /** Open (or reopen) the direct room with someone on the user's own edge of the tree. */
    public function start(Request $request, User $other): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->mayTalk($user, $other), 404);

        [$owner, $peer] = $this->isUplineOf($user, $other) ? [$user, $other] : [$other, $user];

        $room = ChatRoom::firstOrCreate(
            ['kind' => ChatRoom::DIRECT, 'owner_id' => $owner->id, 'peer_id' => $peer->id],
        );

        return redirect()->route('chat.index', ['room' => $room->id]);
    }

    public function replies(Request $request, ChatRoom $room): RedirectResponse
    {
        abort_unless($room->owner_id === $request->user()->id, 403);

        $room->update(['replies_open' => $request->boolean('open')]);

        return redirect()->route('chat.index', ['room' => $room->id])
            ->with('status', $room->replies_open ? 'Replies are open.' : 'Replies are paused.');
    }

    public function lock(Request $request, ChatRoom $room): RedirectResponse
    {
        $user = $request->user();
        abort_unless($room->includes($user), 404);

        if (! $user->chat_pin_hash) {
            return redirect()->route('chat.index', ['room' => $room->id])
                ->withErrors(['pin' => 'Set a chat PIN before locking a conversation.']);
        }

        $this->readState($room, $user)->update(['locked' => true]);
        $request->session()->forget($this->unlockKey($room));

        return redirect()->route('chat.index', ['room' => $room->id])->with('status', 'Conversation locked.');
    }

    public function unlock(Request $request, ChatRoom $room): RedirectResponse
    {
        $user = $request->user();
        abort_unless($room->includes($user), 404);

        $request->validate(['pin' => ['required', 'string']]);

        if (! $user->chat_pin_hash || ! Hash::check($request->input('pin'), $user->chat_pin_hash)) {
            return redirect()->route('chat.index', ['room' => $room->id])->withErrors(['pin' => 'Wrong PIN.']);
        }

        $request->session()->put($this->unlockKey($room), now()->addSeconds(self::UNLOCK_SECONDS)->timestamp);

        return redirect()->route('chat.index', ['room' => $room->id]);
    }

    /** Permanently remove the lock (needs the PIN, so a borrowed session cannot). */
    public function unlockForGood(Request $request, ChatRoom $room): RedirectResponse
    {
        $user = $request->user();
        abort_unless($room->includes($user), 404);

        $request->validate(['pin' => ['required', 'string']]);

        if (! $user->chat_pin_hash || ! Hash::check($request->input('pin'), $user->chat_pin_hash)) {
            return redirect()->route('chat.index', ['room' => $room->id])->withErrors(['pin' => 'Wrong PIN.']);
        }

        $this->readState($room, $user)->update(['locked' => false]);

        return redirect()->route('chat.index', ['room' => $room->id])->with('status', 'Lock removed.');
    }

    public function settings(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'chat_name' => ['nullable', 'string', 'max:40'],
            'pin' => ['nullable', 'digits_between:4,8', 'confirmed'],
            'current_pin' => ['nullable', 'string'],
        ]);

        $changes = ['chat_name' => $data['chat_name'] ?: null];

        if (! empty($data['pin'])) {
            // Changing an existing PIN needs the old one, or the lock would protect nothing.
            if ($user->chat_pin_hash && ! Hash::check((string) ($data['current_pin'] ?? ''), $user->chat_pin_hash)) {
                return back()->withErrors(['current_pin' => 'Your current PIN is wrong.']);
            }

            $changes['chat_pin_hash'] = Hash::make($data['pin']);
        }

        $user->forceFill($changes)->save();

        return back()->with('status', 'Chat settings saved.');
    }

    // ------------------------------------------------------------------

    /** The upline room and, for anyone with accounts under them, their broadcast room. */
    private function ensureStandingRooms(User $user): void
    {
        $upline = $this->uplineOf($user);

        if ($upline) {
            ChatRoom::firstOrCreate(['kind' => ChatRoom::DIRECT, 'owner_id' => $upline->id, 'peer_id' => $user->id]);
        }

        if (User::where('parent_id', $user->id)->exists()) {
            ChatRoom::firstOrCreate(['kind' => ChatRoom::BROADCAST, 'owner_id' => $user->id]);
        }
    }

    /** @return Collection<int, ChatRoom> */
    private function roomsFor(User $user): Collection
    {
        $rooms = ChatRoom::query()
            ->with(['owner:id,username,chat_name,role', 'peer:id,username,chat_name,role'])
            ->where(function ($w) use ($user) {
                $w->where('owner_id', $user->id)
                    ->orWhere('peer_id', $user->id)
                    ->orWhere(fn ($b) => $b->where('kind', ChatRoom::BROADCAST)->where('owner_id', $user->parent_id));
            })
            ->get();

        $unread = $this->unreadCounts($user);
        $last = ChatMessage::query()
            ->whereIn('id', ChatMessage::query()
                ->selectRaw('max(id)')
                ->whereIn('room_id', $rooms->pluck('id'))
                ->groupBy('room_id'))
            ->get()
            ->keyBy('room_id');

        $upline = $this->uplineOf($user);
        $lockedIds = DB::table('chat_reads')
            ->where(['user_id' => $user->id, 'locked' => true])
            ->pluck('room_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return $rooms
            ->each(function (ChatRoom $room) use ($user, $unread, $last, $upline, $lockedIds) {
                $room->setAttribute('unread', $unread[$room->id] ?? 0);
                $room->setAttribute('last', $last[$room->id] ?? null);
                $room->setAttribute('label', $room->displayFor($user));
                $room->setAttribute('is_upline', $upline && $room->kind === ChatRoom::DIRECT
                    && $room->owner_id === $upline->id && $room->peer_id === $user->id);
                $room->setAttribute('locked_for_me', in_array($room->id, $lockedIds, true));
            })
            // Upline first, then the broadcast room, then the rest by recency.
            ->sortBy(fn (ChatRoom $r) => [
                $r->is_upline ? 0 : ($r->kind === ChatRoom::BROADCAST ? 1 : 2),
                -($r->last_message_at?->timestamp ?? 0),
            ])
            ->values();
    }

    /**
     * Accounts the user may message but has no room with yet: their direct
     * children. Listed so a conversation can be started from the sidebar.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function contactsWithoutRoom(User $user, Collection $rooms): \Illuminate\Support\Collection
    {
        $withRoom = $rooms->where('kind', ChatRoom::DIRECT)
            ->flatMap(fn (ChatRoom $r) => [$r->owner_id, $r->peer_id])
            ->unique();

        return User::where('parent_id', $user->id)
            ->whereNotIn('id', $withRoom)
            ->orderBy('username')
            ->get(['id', 'username', 'chat_name', 'role']);
    }

    /** @return Collection<int, ChatMessage> */
    private function page(ChatRoom $room): Collection
    {
        return $room->messages()
            ->with('sender:id,username,chat_name')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
    }

    /** @return array<string, mixed> */
    private function present(ChatMessage $m, User $viewer): array
    {
        return [
            'id' => $m->id,
            'mine' => $m->sender_id === $viewer->id,
            'system' => $m->is_system,
            'author' => $m->sender ? ($m->sender->chat_name ?: $m->sender->username) : 'System',
            'body' => $m->body,
            'at' => $m->created_at->utc()->format('H:i'),
            'day' => $m->created_at->utc()->format('Y-m-d'),
            'ts' => $m->created_at->toIso8601String(),
        ];
    }

    /** @return array<int, int> room id => unread count */
    private function unreadCounts(User $user): array
    {
        return DB::table('chat_messages as m')
            ->join('chat_rooms as r', 'r.id', '=', 'm.room_id')
            ->leftJoin('chat_reads as cr', fn ($j) => $j->on('cr.room_id', '=', 'm.room_id')->where('cr.user_id', $user->id))
            ->where(function ($w) use ($user) {
                $w->where('r.owner_id', $user->id)
                    ->orWhere('r.peer_id', $user->id)
                    ->orWhere(fn ($b) => $b->where('r.kind', ChatRoom::BROADCAST)->where('r.owner_id', $user->parent_id));
            })
            ->where(fn ($w) => $w->whereNull('m.sender_id')->orWhere('m.sender_id', '!=', $user->id))
            ->whereRaw('m.id > coalesce(cr.last_read_id, 0)')
            ->groupBy('m.room_id')
            ->selectRaw('m.room_id, count(*) as n')
            ->pluck('n', 'room_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    private function markRead(ChatRoom $room, User $user, ?int $upTo): void
    {
        if (! $upTo) {
            return;
        }

        DB::table('chat_reads')->upsert(
            [['room_id' => $room->id, 'user_id' => $user->id, 'last_read_id' => $upTo]],
            ['room_id', 'user_id'],
            ['last_read_id' => DB::raw('greatest(chat_reads.last_read_id, excluded.last_read_id)')]
        );
    }

    private function readState(ChatRoom $room, User $user): \Illuminate\Database\Query\Builder
    {
        DB::table('chat_reads')->insertOrIgnore(['room_id' => $room->id, 'user_id' => $user->id]);

        return DB::table('chat_reads')->where(['room_id' => $room->id, 'user_id' => $user->id]);
    }

    private function isLockedFor(ChatRoom $room, User $user, Request $request): bool
    {
        $locked = DB::table('chat_reads')
            ->where(['room_id' => $room->id, 'user_id' => $user->id, 'locked' => true])
            ->exists();

        return $locked && (int) $request->session()->get($this->unlockKey($room), 0) < now()->timestamp;
    }

    private function unlockKey(ChatRoom $room): string
    {
        return 'chat_unlocked.' . $room->id;
    }

    private function uplineOf(User $user): ?User
    {
        if ($user->parent_id) {
            return User::find($user->parent_id);
        }

        return $user->role === 'admin'
            ? null
            : User::where('role', 'admin')->orderBy('id')->first();
    }

    private function isUplineOf(User $a, User $b): bool
    {
        return $this->uplineOf($b)?->id === $a->id;
    }

    private function mayTalk(User $a, User $b): bool
    {
        return $a->id !== $b->id && ($this->isUplineOf($a, $b) || $this->isUplineOf($b, $a));
    }
}
