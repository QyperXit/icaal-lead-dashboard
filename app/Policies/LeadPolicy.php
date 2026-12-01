<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * Managers, admin and staff, manage every lead. Installer users, admin and staff, may only see
 * their own business's leads and move them forward through the installer statuses.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->isManager() || $this->belongsToUsersBusiness($user, $lead);
    }

    public function updateStatus(User $user, Lead $lead): bool
    {
        return ! $user->isManager()
            && $this->belongsToUsersBusiness($user, $lead)
            && $lead->status->installerTransitions() !== [];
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

    private function belongsToUsersBusiness(User $user, Lead $lead): bool
    {
        return $user->installer_id !== null && $lead->installer_id === $user->installer_id;
    }
}
