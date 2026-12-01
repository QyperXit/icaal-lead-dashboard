<?php

namespace App\Actions;

use App\Enums\LeadStatus;
use App\Models\Installer;
use Illuminate\Support\Facades\DB;

/**
 * Deleting an installer keeps its history (D6): won and lost leads keep the link,
 * open leads go back to the managers as new and unallocated, and the business is
 * soft-deleted, which locks its users out.
 */
class DeleteInstaller
{
    /**
     * @return int how many open leads went back to new
     */
    public function handle(Installer $installer): int
    {
        return DB::transaction(function () use ($installer): int {
            $returned = $installer->leads()
                ->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost])
                ->update(['status' => LeadStatus::New, 'installer_id' => null]);

            $installer->delete();

            return $returned;
        });
    }
}
