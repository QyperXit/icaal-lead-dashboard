<?php

namespace App\Http\Controllers\Manage;

use App\Actions\AllocateLead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\AllocationRequest;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class LeadAllocationController extends Controller
{
    public function update(AllocationRequest $request, Lead $lead, AllocateLead $allocateLead): RedirectResponse
    {
        $installer = $request->installer();
        $wasAllocated = $lead->installer_id !== null;

        $allocateLead->allocate($lead, $installer);

        Inertia::flash('toast', ['type' => 'success', 'message' => ($wasAllocated ? 'Reallocated' : 'Allocated')." to {$installer->business_name}."]);

        return to_route('manage.leads.show', $lead);
    }

    public function destroy(Lead $lead, AllocateLead $allocateLead): RedirectResponse
    {
        Gate::authorize('allocate', $lead);

        $allocateLead->unallocate($lead);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lead unallocated. It is New again.']);

        return to_route('manage.leads.show', $lead);
    }
}
