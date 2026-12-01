<?php

namespace App\Http\Controllers\Manage;

use App\Actions\SaveUser;
use App\Enums\Portal;
use App\Http\Controllers\Concerns\RendersUserPages;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin managers manage the management team. Routes sit behind portal:management,admin.
 */
class ManagerController extends Controller
{
    use RendersUserPages;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $managers = User::where('portal', Portal::Management)->orderBy('name')->get();

        return Inertia::render('users/index', [
            'title' => 'Managers',
            'description' => 'Accounts in the management portal',
            'createUrl' => route('manage.users.create'),
            'users' => $managers->map(fn (User $manager) => $this->userRow(
                $request,
                $manager,
                route('manage.users.edit', $manager),
                route('manage.users.destroy', $manager),
            )),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', User::class);

        return $this->userForm($request, null, 'Add manager', route('manage.users.store'), route('manage.users.index'));
    }

    public function store(UserRequest $request, SaveUser $saveUser): RedirectResponse
    {
        $manager = $saveUser->create($request->details(), $request->role(), Portal::Management);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$manager->name} added."]);

        return to_route('manage.users.index');
    }

    public function edit(Request $request, User $manager): Response
    {
        Gate::authorize('update', $manager);

        return $this->userForm($request, $manager, "Edit {$manager->name}", route('manage.users.update', $manager), route('manage.users.index'));
    }

    public function update(UserRequest $request, User $manager, SaveUser $saveUser): RedirectResponse
    {
        $saveUser->update($manager, $request->details(), $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$manager->name} updated."]);

        return to_route('manage.users.index');
    }

    public function destroy(User $manager): RedirectResponse
    {
        Gate::authorize('delete', $manager);

        $manager->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$manager->name} removed."]);

        return to_route('manage.users.index');
    }
}
