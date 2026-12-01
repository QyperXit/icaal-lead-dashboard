<?php

namespace App\Http\Requests\Manage;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Rules\UkPostcode;
use App\Support\Postcode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * One form for a lead and its customer. Status is only accepted when editing, from the manager's
 * allowed list; a new lead is always "new". The installer is never taken from this form:
 * allocation has its own endpoint.
 */
class LeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->lead();

        return $lead !== null
            ? $this->user()?->can('update', $lead) ?? false
            : $this->user()?->can('create', Lead::class) ?? false;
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
        $lead = $this->lead();

        $rules = [
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.email' => ['required', 'string', 'email', 'max:255'],
            'customer.phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()\-]+$/'],
            'customer.address' => ['required', 'string', 'max:255'],
            'customer.postcode' => ['required', 'string', new UkPostcode],
            'product' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'source' => ['required', 'string', 'max:100'],
            'received_at' => ['required', 'date', 'before_or_equal:now'],
        ];

        if ($lead !== null) {
            $rules['customer.email'][] = Rule::unique('customers', 'email')->ignore($lead->customer_id);
            $rules['status'] = ['required', Rule::in(array_map(
                fn (LeadStatus $status) => $status->value,
                LeadStatus::managerOptions($lead->installer_id !== null),
            ))];
        }

        return $rules;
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
            'received_at' => 'date received',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer.phone.regex' => 'The phone number may only contain digits, spaces, +, ( ) and -.',
            'customer.email.unique' => 'Another customer already uses this email.',
            'status.in' => 'Choose a status that fits the lead: use Allocate or Unallocate to move between New and Allocated.',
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

    /**
     * @return array{product: string, notes: string|null, source: string, received_at: Carbon}
     */
    public function leadDetails(): array
    {
        return [
            'product' => $this->string('product')->value(),
            'notes' => $this->filled('notes') ? $this->string('notes')->value() : null,
            'source' => $this->string('source')->value(),
            'received_at' => Carbon::parse($this->string('received_at')->value()),
        ];
    }

    public function status(): LeadStatus
    {
        return LeadStatus::from($this->string('status')->value());
    }

    private function lead(): ?Lead
    {
        $lead = $this->route('lead');

        return $lead instanceof Lead ? $lead : null;
    }
}
