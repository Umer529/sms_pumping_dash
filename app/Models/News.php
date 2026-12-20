<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An announcement the admin posts for agents, clients, or everyone. */
class News extends Model
{
    protected $table = 'news';

    protected $fillable = [
        'headline',
        'body',
        'audience',
        'created_by',
    ];

    public const AUDIENCES = [
        'everyone' => 'Everyone',
        'agents' => 'Agents',
        'clients' => 'Clients',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * What this user should see on their panel. Admins manage every item,
     * so they see the lot; managers read the agent-side announcements.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $audiences = match ($user->role) {
            'agent', 'manager' => ['everyone', 'agents'],
            'client' => ['everyone', 'clients'],
            default => ['everyone'],
        };

        return $query->whereIn('audience', $audiences);
    }
}
