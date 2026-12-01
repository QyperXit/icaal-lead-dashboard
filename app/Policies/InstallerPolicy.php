<?php

namespace App\Policies;

use App\Models\Installer;
use App\Models\User;

/**
 * The brief gives installer management to all managers, admin and staff alike.
 * Only user management is admin-only (D8).
 */
class InstallerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Installer $installer): bool
    {
        return $user->isManager();
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Installer $installer): bool
    {
        return $user->isManager();
    }

    public function delete(User $user, Installer $installer): bool
    {
        return $user->isManager();
    }
}
