<?php

namespace App\Http\Controllers\Manage;

use App\Actions\DeleteInstaller;
use App\Enums\LeadStatus;
use App\Http\Controllers\Concerns\RendersUserPages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\InstallerRequest;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InstallerController extends Controller
{
    use RendersUserPages;

    public function index(): Response
    {
        Gate::authorize('viewAny', Installer::class);

        $installers = Installer::query()
            ->withCount([
                'users',
                'leads as active_leads_count' => fn (Builder $query) => $query->whereIn('status', [
                    LeadStatus::Allocated, LeadStatus::Contacted, LeadStatus::Quoted,
                ]),
            ])
            ->orderBy('business_name')
            ->paginate(15)
            ->through(fn (Installer $installer) => [
                'id' => $installer->id,
                'business_name' => $installer->business_name,
                'contact_name' => $installer->contact_name,
                'postcode' => $installer->postcode,
                'users_count' => $installer->getAttribute('users_count'),
                'active_leads_count' => $installer->getAttribute('active_leads_count'),
            ]);

        return Inertia::render('manage/installers/index', [
            'installers' => $installers,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Installer::class);

        return Inertia::render('manage/installers/form', ['installer' => null]);
    }

    public function store(InstallerRequest $request): RedirectResponse
    {
        $installer = Installer::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$installer->business_name} added."]);

        return to_route('manage.installers.show', $installer);
    }

    public function show(Request $request, Installer $installer): Response
    {
        Gate::authorize('view', $installer);

        $installer->load([
            'users' => fn ($query) => $query->select(['id', 'installer_id', 'name', 'email', 'role'])->orderBy('name'),
            'leads' => fn ($query) => $query->with('customer:id,name,postcode')->latest('received_at'),
        ]);

        return Inertia::render('manage/installers/show', [
            'installer' => $this->details($installer),
            'users' => $installer->users->map(fn (User $user) => $this->userRow(
                $request,
                $user,
                route('manage.installers.users.edit', [$installer, $user]),
                route('manage.installers.users.destroy', [$installer, $user]),
            )),
            'canManageUsers' => $request->user()?->can('create', User::class) ?? false,
            'addUserUrl' => route('manage.installers.users.create', $installer),
            'leads' => $installer->leads->map(fn (Lead $lead) => [
                'id' => $lead->id,
                'customer' => $lead->customer->name,
                'postcode' => $lead->customer->postcode,
                'product' => $lead->product,
                'status' => ['value' => $lead->status->value, 'label' => $lead->status->label()],
                'received_at' => $lead->received_at->toDateString(),
            ]),
        ]);
    }

    public function edit(Installer $installer): Response
    {
        Gate::authorize('update', $installer);

        return Inertia::render('manage/installers/form', [
            'installer' => $this->details($installer),
        ]);
    }

    public function update(InstallerRequest $request, Installer $installer): RedirectResponse
    {
        $installer->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$installer->business_name} updated."]);

        return to_route('manage.installers.show', $installer);
    }

    public function destroy(Installer $installer, DeleteInstaller $deleteInstaller): RedirectResponse
    {
        Gate::authorize('delete', $installer);

        $returned = $deleteInstaller->handle($installer);

        $message = $returned === 0
            ? "{$installer->business_name} deleted."
            : "{$installer->business_name} deleted. {$returned} open ".($returned === 1 ? 'lead' : 'leads').' went back to New.';

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('manage.installers.index');
    }

    /**
     * @return array<string, int|string>
     */
    private function details(Installer $installer): array
    {
        return $installer->only(['id', 'business_name', 'contact_name', 'email', 'phone', 'address', 'postcode']);
    }
}
