<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatRoom extends Model
{
    public const DIRECT = 'direct';

    public const BROADCAST = 'broadcast';

    protected $fillable = ['kind', 'owner_id', 'peer_id', 'title', 'replies_open', 'last_message_at'];

    protected $casts = [
        'replies_open' => 'boolean',
        'last_message_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'room_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function peer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peer_id');
    }

    /**
     * Who may read the room.
     *
     * A broadcast room has no peer: its audience is every account directly
     * under the owner, so it is resolved through parent_id rather than stored.
     */
    public function includes(User $user): bool
    {
        if ($this->owner_id === $user->id) {
            return true;
        }

        return $this->kind === self::BROADCAST
            ? $user->parent_id === $this->owner_id
            : $this->peer_id === $user->id;
    }

    /**
     * The owner always may post. The other side of a direct room may post
     * while replies are open; a broadcast room's audience never posts, it is
     * announcements only.
     */
    public function mayPost(User $user): bool
    {
        if ($this->owner_id === $user->id) {
            return true;
        }

        return $this->kind === self::DIRECT
            && $this->peer_id === $user->id
            && $this->replies_open;
    }

    /** The other party as the given user sees it. */
    public function displayFor(User $user): string
    {
        if ($this->kind === self::BROADCAST) {
            return $this->title ?: 'All clients';
        }

        $other = $this->owner_id === $user->id ? $this->peer : $this->owner;

        return $other ? ($other->chat_name ?: $other->username) : 'Deleted account';
    }
}
