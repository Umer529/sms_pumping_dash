<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccountContext;

/**
 * Who may manage account rows.
 *
 * Creation follows the chain: admin makes managers and agents, managers
 * make agents, agents make clients. Nobody edits a row outside their
 * subtree and nobody deletes themselves.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasRole(
            AccountContext::ROLE_ADMIN,
            AccountContext::ROLE_MANAGER,
            AccountContext::ROLE_AGENT,
        );
    }

    public function view(User $actor, User $target): bool
    {
        return $target->isVisibleTo($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole(
            AccountContext::ROLE_ADMIN,
            AccountContext::ROLE_MANAGER,
            AccountContext::ROLE_AGENT,
        );
    }

    /** Which roles $actor is allowed to bring into existence. */
    public function createRole(User $actor, string $role): bool
    {
        return match ($actor->role) {
            AccountContext::ROLE_ADMIN => in_array($role, [
                AccountContext::ROLE_MANAGER,
                AccountContext::ROLE_AGENT,
                AccountContext::ROLE_CLIENT,
                AccountContext::ROLE_TEST,
            ], true),
            AccountContext::ROLE_MANAGER => $role === AccountContext::ROLE_AGENT,
            AccountContext::ROLE_AGENT => $role === AccountContext::ROLE_CLIENT,
            default => false,
        };
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        // Own profile is always editable; see ProfileController for the
        // narrower field whitelist that applies there.
        if ($actor->getKey() === $target->getKey()) {
            return true;
        }

        return $target->isVisibleTo($actor)
            && $actor->hasRole(AccountContext::ROLE_MANAGER, AccountContext::ROLE_AGENT);
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->getKey() === $target->getKey()) {
            return false;
        }

        return $actor->isAdmin();
    }

    /** Enabling/disabling an account is an admin-and-upline action. */
    public function toggleStatus(User $actor, User $target): bool
    {
        if ($actor->getKey() === $target->getKey()) {
            return false;
        }

        return $actor->isAdmin()
            || ($target->isVisibleTo($actor) && $actor->hasRole(AccountContext::ROLE_MANAGER));
    }
}
