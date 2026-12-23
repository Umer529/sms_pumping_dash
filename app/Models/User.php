<?php

namespace App\Models;

use App\Support\AccountContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * One table for every actor. `role` plus the `parent_id` self-reference
 * forms the chain admin -> manager -> agent -> client. Test accounts have
 * no parent.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'parent_id',
        'role',
        'username',
        'password',
        'name',
        'company',
        'email',
        'phone',
        'skype',
        'address',
        'country',
        'currency',
        'api_token',
        'status',
        'created_via',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'balance_cents' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === AccountContext::ROLE_ADMIN;
    }

    /** Named hasRole, not is(), which Eloquent already uses for identity. */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** A disabled account takes everyone below it offline too, without touching their own status. */
    public function isActive(): bool
    {
        return $this->status === 'active' && ! $this->blockedBy();
    }

    /** The nearest disabled account above this one, if any. Parents must be loaded with their status. */
    public function blockedBy(): ?self
    {
        for ($u = $this->parent; $u; $u = $u->parent) {
            if ($u->status !== 'active') {
                return $u;
            }
        }

        return null;
    }

    /**
     * True when this user sits at or below $other in the account tree.
     * Used by policies to answer "may I touch this row?".
     */
    public function isVisibleTo(self $other): bool
    {
        if ($other->isAdmin()) {
            return true;
        }

        return in_array(
            $this->getKey(),
            AccountContext::forUser($other)->visibleUserIds(),
            true
        );
    }
}
