<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccountContext;

/**
 * Number ranges are platform configuration: admin-only for every mutation.
 * Other roles read ranges indirectly through their own numbers, so there is
 * a permissive viewAny but no write path.
 */
class RangePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Deleting a range cascades to its numbers, so the controller must also
     * refuse while numbers still exist. This only answers the role question.
     */
    public function delete(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function import(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function allocate(User $actor): bool
    {
        return $actor->hasRole(AccountContext::ROLE_ADMIN, AccountContext::ROLE_MANAGER);
    }
}
