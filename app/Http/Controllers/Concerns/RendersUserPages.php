<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page data shared by the three user management screens: managers, an installer's users
 * (from the management portal) and an installer admin's own team.
 */
trait RendersUserPages
{
    /**
     * @return array<string, mixed>
     */
    protected function userRow(Request $request, User $user, string $editUrl, string $deleteUrl): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->label(),
            'isSelf' => $user->is($request->user()),
            'editUrl' => $editUrl,
            'deleteUrl' => $deleteUrl,
        ];
    }

    protected function userForm(Request $request, ?User $user, string $title, string $submitUrl, string $cancelUrl): Response
    {
        return Inertia::render('users/form', [
            'title' => $title,
            'user' => $user === null ? null : [...$user->only(['id', 'name', 'email']), 'role' => $user->role->value],
            'roles' => array_map(fn (Role $role) => ['value' => $role->value, 'label' => $role->label()], Role::cases()),
            'roleLocked' => $user !== null && $user->is($request->user()),
            'submit' => ['url' => $submitUrl, 'method' => $user === null ? 'post' : 'put'],
            'cancelUrl' => $cancelUrl,
        ]);
    }
}
