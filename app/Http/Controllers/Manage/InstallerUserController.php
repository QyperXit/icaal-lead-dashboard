<?php

namespace App\Http\Controllers\Manage;

use App\Actions\SaveUser;
use App\Enums\Portal;
use App\Http\Controllers\Concerns\RendersUserPages;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Installer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin managers manage any installer's users. The list lives on the installer profile.
 * {user} is scoped to {installer}, so another installer's user is a 404.
 */
class InstallerUserController extends Controller
{
    use RendersUserPages;

    public function create(Request $request, Installer $installer): Response
    {
        Gate::authorize('create', User::class);

        return $this->userForm(
            $request,
            null,
            "Add a user to {$installer->business_name}",
            route('manage.installers.users.store', $installer),
            route('manage.installers.show', $installer),
        );
    }

    public function store(UserRequest $request, Installer $installer, SaveUser $saveUser): RedirectResponse
    {
        $user = $saveUser->create($request->details(), $request->role(), Portal::Installer, $installer);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} added to {$installer->business_name}."]);

        return to_route('manage.installers.show', $installer);
    }

    public function edit(Request $request, Installer $installer, User $user): Response
    {
        Gate::authorize('update', $user);

        return $this->userForm(
            $request,
            $user,
            "Edit {$user->name}",
            route('manage.installers.users.update', [$installer, $user]),
            route('manage.installers.show', $installer),
        );
    }

    public function update(UserRequest $request, Installer $installer, User $user, SaveUser $saveUser): RedirectResponse
    {
        $saveUser->update($user, $request->details(), $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} updated."]);

        return to_route('manage.installers.show', $installer);
    }

    public function destroy(Installer $installer, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} removed from {$installer->business_name}."]);

        return to_route('manage.installers.show', $installer);
    }
}
