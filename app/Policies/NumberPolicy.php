<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccountContext;

/**
 * Row actions on allocated numbers.
 *
 * The Number model lands in phase 7, so $number is intentionally untyped —
 * these methods only read assigned_agent_id / assigned_client_id, which the
 * schema already guarantees.
 *
 * Listing is handled by the BelongsToAccount global scope, not here; these
 * guard the single-row verbs where an id arrives from the request.
 */
class NumberPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor, $number): bool
    {
        return $this->owns($actor, $number);
    }

    /** Numbers are created by pool import, never by hand. */
    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function export(User $actor): bool
    {
        return $actor->isActive();
    }

    public function update(User $actor, $number): bool
    {
        return $this->owns($actor, $number);
    }

    /** Flipping a number to/from test status. */
    public function toggleTest(User $actor, $number): bool
    {
        return $this->owns($actor, $number);
    }

    public function unassign(User $actor, $number): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->hasRole(AccountContext::ROLE_MANAGER) && $this->owns($actor, $number);
    }

    public function delete(User $actor, $number): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->hasRole(AccountContext::ROLE_MANAGER) && $this->owns($actor, $number);
    }

    private function owns(User $actor, $number): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        $visible = AccountContext::forUser($actor)->visibleUserIds();

        return in_array((int) ($number->assigned_agent_id ?? 0), $visible, true)
            || in_array((int) ($number->assigned_client_id ?? 0), $visible, true);
    }
}
