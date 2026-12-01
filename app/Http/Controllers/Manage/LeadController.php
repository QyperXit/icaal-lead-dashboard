<?php

namespace App\Http\Controllers\Manage;

use App\Actions\FindOrCreateCustomer;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\LeadRequest;
use App\Models\Installer;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Lead::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'installer' => ['nullable', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value !== 'unallocated' && ! Installer::withTrashed()->whereKey($value)->exists()) {
                    $fail('Choose an installer from the list.');
                }
            }],
        ]);

        $leads = Lead::query()
            ->with(['customer:id,name,postcode', 'installer:id,business_name,deleted_at'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['installer'] ?? null, fn (Builder $query, string $installer) => $installer === 'unallocated'
                ? $query->whereNull('installer_id')
                : $query->where('installer_id', $installer))
            ->latest('received_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Lead $lead) => [
                'id' => $lead->id,
                'received_at' => $lead->received_at->toDateString(),
                'customer' => $lead->customer->name,
                'postcode' => $lead->customer->postcode,
                'product' => $lead->product,
                'source' => $lead->source,
                'status' => $lead->status->toArray(),
                'installer' => $this->installerName($lead),
            ]);

        return Inertia::render('manage/leads/index', [
            'leads' => $leads,
            'filters' => ['status' => $filters['status'] ?? '', 'installer' => (string) ($filters['installer'] ?? '')],
            'statuses' => array_map(fn (LeadStatus $status) => $status->toArray(), LeadStatus::cases()),
            'installers' => $this->installerOptions(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Lead::class);

        return Inertia::render('manage/leads/form', [
            'lead' => null,
            'statusOptions' => [],
            'now' => now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(LeadRequest $request, FindOrCreateCustomer $findOrCreateCustomer): RedirectResponse
    {
        ['lead' => $lead, 'existing' => $existing] = DB::transaction(function () use ($request, $findOrCreateCustomer) {
            ['customer' => $customer, 'existing' => $existing] = $findOrCreateCustomer->handle($request->customerDetails());

            $lead = new Lead($request->leadDetails());
            $lead->customer()->associate($customer);
            $lead->status = LeadStatus::New;
            $lead->save();

            return ['lead' => $lead, 'existing' => $existing];
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $existing
            ? "Lead added for existing customer {$lead->customer->name}. Their stored details were kept; edit the lead to change them."
            : 'Lead added.']);

        return to_route('manage.leads.show', $lead);
    }

    public function show(Lead $lead): Response
    {
        Gate::authorize('view', $lead);

        $lead->load(['customer', 'installer:id,business_name,deleted_at']);

        $otherLeads = $lead->customer->leads()
            ->whereKeyNot($lead->id)
            ->latest('received_at')
            ->get(['id', 'customer_id', 'product', 'status', 'received_at']);

        return Inertia::render('manage/leads/show', [
            'lead' => [
                ...$this->details($lead),
                'installer' => $lead->installer === null ? null : [
                    'id' => $lead->installer->id,
                    'name' => $this->installerName($lead),
                    'deleted' => $lead->installer->trashed(),
                ],
                'closed' => $lead->status->isClosed(),
            ],
            'otherLeads' => $otherLeads->map(fn (Lead $other) => [
                'id' => $other->id,
                'product' => $other->product,
                'status' => $other->status->toArray(),
                'received_at' => $other->received_at->toDateString(),
            ]),
            'installers' => $this->installerOptions(),
        ]);
    }

    public function edit(Lead $lead): Response
    {
        Gate::authorize('update', $lead);

        $lead->load('customer');

        return Inertia::render('manage/leads/form', [
            'lead' => [
                ...$this->details($lead),
                'customerLeadCount' => $lead->customer->leads()->count(),
            ],
            'statusOptions' => array_map(
                fn (LeadStatus $status) => $status->toArray(),
                LeadStatus::managerOptions($lead->installer_id !== null),
            ),
            'now' => now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(LeadRequest $request, Lead $lead): RedirectResponse
    {
        DB::transaction(function () use ($request, $lead) {
            $lead->customer()->firstOrFail()->update($request->customerDetails());

            $lead->fill($request->leadDetails());
            $lead->status = $request->status();
            $lead->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lead updated.']);

        return to_route('manage.leads.show', $lead);
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        Gate::authorize('delete', $lead);

        $lead->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Lead #{$lead->id} deleted. The customer record was kept."]);

        return to_route('manage.leads.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function details(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'product' => $lead->product,
            'notes' => $lead->notes,
            'source' => $lead->source,
            'received_at' => $lead->received_at->format('Y-m-d\TH:i'),
            'status' => $lead->status->toArray(),
            'customer' => $lead->customer->only(['id', 'name', 'email', 'phone', 'address', 'postcode']),
        ];
    }

    private function installerName(Lead $lead): ?string
    {
        if ($lead->installer === null) {
            return null;
        }

        return $lead->installer->business_name.($lead->installer->trashed() ? ' (deleted)' : '');
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function installerOptions(): array
    {
        return array_values(Installer::orderBy('business_name')
            ->get(['id', 'business_name'])
            ->map(fn (Installer $installer) => ['id' => $installer->id, 'name' => $installer->business_name])
            ->all());
    }
}
