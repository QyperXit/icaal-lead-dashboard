<?php

namespace App\Http\Controllers\Installer;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Installer\LeadStatusRequest;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every lookup starts from Lead::visibleTo(): an installer user only ever reaches their own business's leads.
 */
class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user($request);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(LeadStatus::class)->except([LeadStatus::New])],
        ]);

        $leads = Lead::visibleTo($user)
            ->with('customer:id,name,postcode')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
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
                'status' => $lead->status->toArray(),
            ]);

        return Inertia::render('installer/leads/index', [
            'leads' => $leads,
            'filters' => ['status' => $filters['status'] ?? ''],
            'statuses' => array_map(
                fn (LeadStatus $status) => $status->toArray(),
                array_values(array_filter(LeadStatus::cases(), fn (LeadStatus $status) => $status !== LeadStatus::New)),
            ),
        ]);
    }

    public function show(Request $request, int $lead): Response
    {
        $lead = Lead::visibleTo($this->user($request))->with('customer')->findOrFail($lead);

        Gate::authorize('view', $lead);

        return Inertia::render('installer/leads/show', [
            'lead' => [
                'id' => $lead->id,
                'product' => $lead->product,
                'notes' => $lead->notes,
                'source' => $lead->source,
                'received_at' => $lead->received_at->format('Y-m-d H:i'),
                'status' => $lead->status->toArray(),
                'customer' => $lead->customer->only(['name', 'email', 'phone', 'address', 'postcode']),
            ],
            'nextStatuses' => array_map(
                fn (LeadStatus $status) => $status->toArray(),
                $lead->status->installerTransitions(),
            ),
        ]);
    }

    public function updateStatus(LeadStatusRequest $request): RedirectResponse
    {
        $lead = $request->lead();
        $lead->status = $request->status();
        $lead->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Lead #{$lead->id} marked as {$lead->status->label()}."]);

        return to_route('installer.leads.show', $lead->id);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
