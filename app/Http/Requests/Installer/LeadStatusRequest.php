<?php

namespace App\Http\Requests\Installer;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Only "status" is read. The lead is found through the user's own business, so another
 * business's lead is a 404 before any permission check or validation runs.
 */
class LeadStatusRequest extends FormRequest
{
    private ?Lead $lead = null;

    public function authorize(): bool
    {
        return $this->user()?->can('updateStatus', $this->lead()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_map(
                fn (LeadStatus $status) => $status->value,
                $this->lead()->status->installerTransitions(),
            ))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => "A lead that is {$this->lead()->status->label()} can't be moved to that status.",
        ];
    }

    public function lead(): Lead
    {
        $user = $this->user();
        abort_if($user === null, 403);

        $id = $this->route('lead');

        return $this->lead ??= Lead::visibleTo($user)->findOrFail(is_numeric($id) ? (int) $id : 0);
    }

    public function status(): LeadStatus
    {
        return LeadStatus::from($this->string('status')->value());
    }
}
