<?php

namespace App\Http\Controllers\Installer;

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
 * Installer admins manage their own business's users. Routes sit behind portal:installer,admin,
 * and {member} only finds users of the admin's own business.
 */
class TeamController extends Controller
{
    use RendersUserPages;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $members = User::where('installer_id', $this->business($request)->id)->orderBy('name')->get();

        return Inertia::render('users/index', [
            'title' => 'Team',
            'description' => 'People at your business who can log in',
            'createUrl' => route('installer.users.create'),
            'users' => $members->map(fn (User $member) => $this->userRow(
                $request,
                $member,
                route('installer.users.edit', $member),
                route('installer.users.destroy', $member),
            )),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', User::class);

        return $this->userForm($request, null, 'Add a team member', route('installer.users.store'), route('installer.users.index'));
    }

    public function store(UserRequest $request, SaveUser $saveUser): RedirectResponse
    {
        $member = $saveUser->create($request->details(), $request->role(), Portal::Installer, $this->business($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$member->name} added."]);

        return to_route('installer.users.index');
    }

    public function edit(Request $request, User $member): Response
    {
        Gate::authorize('update', $member);

        return $this->userForm($request, $member, "Edit {$member->name}", route('installer.users.update', $member), route('installer.users.index'));
    }

    public function update(UserRequest $request, User $member, SaveUser $saveUser): RedirectResponse
    {
        $saveUser->update($member, $request->details(), $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$member->name} updated."]);

        return to_route('installer.users.index');
    }

    public function destroy(User $member): RedirectResponse
    {
        Gate::authorize('delete', $member);

        $member->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$member->name} removed."]);

        return to_route('installer.users.index');
    }

    private function business(Request $request): Installer
    {
        return Installer::findOrFail($request->user()?->installer_id);
    }
}
