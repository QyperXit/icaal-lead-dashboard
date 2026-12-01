<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * Managers, admin and staff, manage every lead. Installer users get their own,
 * narrower rules in the installer portal (S5).
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->isManager();
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->isManager();
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->isManager();
    }

    public function allocate(User $user, Lead $lead): bool
    {
        return $user->isManager();
    }
}
