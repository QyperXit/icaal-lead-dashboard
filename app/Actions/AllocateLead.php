<?php

namespace App\Actions;

use App\Enums\LeadStatus;
use App\Models\Installer;
use App\Models\Lead;
use App\Notifications\LeadAllocated;
use Illuminate\Validation\ValidationException;

/**
 * The only place a lead's installer changes. Allocating always restarts the lead at "allocated",
 * unallocating puts it back to "new", and won or lost leads can't be moved.
 * The new installer is emailed whenever a lead is allocated to them.
 */
class AllocateLead
{
    public function allocate(Lead $lead, Installer $installer): void
    {
        $this->ensureOpen($lead);

        if ($lead->installer_id === $installer->id) {
            throw ValidationException::withMessages([
                'installer_id' => "This lead is already allocated to {$installer->business_name}.",
            ]);
        }

        $lead->installer()->associate($installer);
        $lead->status = LeadStatus::Allocated;
        $lead->save();

        $installer->notify(new LeadAllocated($lead));
    }

    public function unallocate(Lead $lead): void
    {
        $this->ensureOpen($lead);

        $lead->installer()->dissociate();
        $lead->status = LeadStatus::New;
        $lead->save();
    }

    private function ensureOpen(Lead $lead): void
    {
        if ($lead->status->isClosed()) {
            throw ValidationException::withMessages([
                'installer_id' => "This lead is {$lead->status->label()}, so it can't be moved to another installer.",
            ]);
        }
    }
}
