<?php

namespace App\Http\Requests\Manage;

use App\Models\Installer;
use App\Models\Lead;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead instanceof Lead && ($this->user()?->can('allocate', $lead) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'installer_id' => ['required', 'integer', Rule::exists('installers', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'installer_id.required' => 'Choose an installer.',
            'installer_id.exists' => 'Choose an installer from the list.',
        ];
    }

    public function installer(): Installer
    {
        return Installer::findOrFail($this->integer('installer_id'));
    }
}
