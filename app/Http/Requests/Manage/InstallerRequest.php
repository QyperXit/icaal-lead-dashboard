<?php

namespace App\Http\Requests\Manage;

use App\Models\Installer;
use App\Rules\UkPostcode;
use App\Support\Postcode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InstallerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $installer = $this->route('installer');

        return $installer instanceof Installer
            ? $this->user()?->can('update', $installer) ?? false
            : $this->user()?->can('create', Installer::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'postcode' => Postcode::normalise($this->input('postcode')),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()\-]+$/'],
            'address' => ['required', 'string', 'max:255'],
            'postcode' => ['required', 'string', new UkPostcode],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number may only contain digits, spaces, +, ( ) and -.',
        ];
    }
}
