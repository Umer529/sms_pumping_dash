<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccountContext;

/**
 * Payout requests. Managers and agents raise them for themselves; only
 * admin approves, pays or rejects — the requester must never be able to
 * approve their own money.
 *
 * The PaymentRequest model lands in phase 14; $request stays untyped and
 * only user_id / status are read.
 */
class PaymentRequestPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor, $request): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return in_array(
            (int) ($request->user_id ?? 0),
            AccountContext::forUser($actor)->visibleUserIds(),
            true
        );
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole(
            AccountContext::ROLE_ADMIN,
            AccountContext::ROLE_MANAGER,
            AccountContext::ROLE_AGENT,
            AccountContext::ROLE_CLIENT,
        );
    }

    /** Only while still pending, and only by the requester. */
    public function update(User $actor, $request): bool
    {
        if (($request->status ?? null) !== 'pending') {
            return false;
        }

        return (int) ($request->user_id ?? 0) === $actor->getKey();
    }

    public function approve(User $actor, $request): bool
    {
        if (! $actor->isAdmin()) {
            return false;
        }

        // Even admin does not approve their own request.
        return (int) ($request->user_id ?? 0) !== $actor->getKey();
    }

    public function reject(User $actor, $request): bool
    {
        return $this->approve($actor, $request);
    }

    public function delete(User $actor, $request): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return ($request->status ?? null) === 'pending'
            && (int) ($request->user_id ?? 0) === $actor->getKey();
    }
}
