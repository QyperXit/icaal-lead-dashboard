<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $customer_id
 * @property int|null $installer_id
 * @property string $product
 * @property string|null $notes
 * @property string $source
 * @property Carbon $received_at
 * @property LeadStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['product', 'notes', 'source', 'received_at'])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'status' => LeadStatus::class,
        ];
    }

    /**
     * The leads a user may see: managers see every lead, installer users only their own business's.
     * Installer pages look leads up through this scope, so another business's lead is "not found" (404)
     * and its existence is never confirmed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->isManager()) {
            return;
        }

        if ($user->installer_id === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('installer_id', $user->installer_id);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Includes soft-deleted installers, so a won or lost lead still shows who handled it.
     *
     * @return BelongsTo<Installer, $this>
     */
    public function installer(): BelongsTo
    {
        return $this->belongsTo(Installer::class)->withTrashed();
    }
}
