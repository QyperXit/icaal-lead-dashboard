<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Admins manage users; staff manage nobody (D8). Admin managers manage managers and every
 * installer's users; installer admins only their own business's users.
 * Nobody removes their own account (the role rule is in UserRequest).
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $this->inActorsScope($actor, $target);
    }

    public function delete(User $actor, User $target): Response
    {
        if ($actor->is($target)) {
            return Response::deny("You can't remove your own account.");
        }

        return $this->update($actor, $target)
            ? Response::allow()
            : Response::deny();
    }

    private function inActorsScope(User $actor, User $target): bool
    {
        return $actor->isManager()
            || ($target->installer_id !== null && $target->installer_id === $actor->installer_id);
    }
}
