<?php

namespace App\Http\Requests\Api;

use App\Rules\UkPostcode;
use App\Support\Postcode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the customer, product and notes are read. Status, installer, source and date received
 * are set by the server, so anything else in the body is ignored.
 */
class IntakeLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $customer = $this->input('customer');

        if (is_array($customer)) {
            $customer['postcode'] = Postcode::normalise($customer['postcode'] ?? null);
            $customer['email'] = is_string($customer['email'] ?? null) ? mb_strtolower(trim($customer['email'])) : ($customer['email'] ?? null);
            $this->merge(['customer' => $customer]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.email' => ['required', 'string', 'email', 'max:255'],
            'customer.phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()\-]+$/'],
            'customer.address' => ['required', 'string', 'max:255'],
            'customer.postcode' => ['required', 'string', new UkPostcode],
            'product' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer.phone.regex' => 'The customer phone may only contain digits, spaces, +, ( ) and -.',
            'customer.postcode' => 'The customer postcode must be a valid UK postcode, for example SO14 3JX.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer.name' => 'customer name',
            'customer.email' => 'customer email',
            'customer.phone' => 'customer phone',
            'customer.address' => 'customer address',
            'customer.postcode' => 'customer postcode',
        ];
    }

    /**
     * @return array{name: string, email: string, phone: string, address: string, postcode: string}
     */
    public function customerDetails(): array
    {
        return [
            'name' => $this->string('customer.name')->value(),
            'email' => $this->string('customer.email')->value(),
            'phone' => $this->string('customer.phone')->value(),
            'address' => $this->string('customer.address')->value(),
            'postcode' => $this->string('customer.postcode')->value(),
        ];
    }
}
