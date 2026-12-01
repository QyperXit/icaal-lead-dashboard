<?php

namespace App\Actions;

use App\Enums\Portal;
use App\Enums\Role;
use App\Models\Installer;
use App\Models\User;

/**
 * Portal and installer come from the page the admin is on, never from the form.
 * Role comes from the form, but UserRequest stops anyone changing their own.
 */
class SaveUser
{
    /**
     * @param  array{name: string, email: string, password: string|null}  $details
     */
    public function create(array $details, Role $role, Portal $portal, ?Installer $installer = null): User
    {
        $user = new User([
            'name' => $details['name'],
            'email' => $details['email'],
            'password' => $details['password'],
        ]);
        $user->portal = $portal;
        $user->role = $role;
        $user->installer_id = $installer?->id;
        $user->save();

        return $user;
    }

    /**
     * @param  array{name: string, email: string, password: string|null}  $details
     */
    public function update(User $user, array $details, Role $role): void
    {
        $user->fill(['name' => $details['name'], 'email' => $details['email']]);

        if ($details['password'] !== null) {
            $user->password = $details['password'];
        }

        $user->role = $role;
        $user->save();
    }
}
