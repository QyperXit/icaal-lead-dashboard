<?php

namespace App\Actions;

use App\Enums\LeadStatus;
use App\Models\Installer;
use App\Models\Lead;
use Illuminate\Validation\ValidationException;

/**
 * The only place a lead's installer changes. Allocating always restarts the lead at "allocated",
 * unallocating puts it back to "new", and won or lost leads can't be moved.
 */
class AllocateLead
{
    public function allocate(Lead $lead, Installer $installer): void
    {
        $this->ensureOpen($lead);

        $lead->installer()->associate($installer);
        $lead->status = LeadStatus::Allocated;
        $lead->save();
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
