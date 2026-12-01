<?php

namespace App\Actions;

use App\Models\Customer;

/**
 * A repeat enquiry reuses the customer with the same email and never overwrites their stored details (D7).
 * Otherwise anyone who knows a customer's email could change their address.
 */
class FindOrCreateCustomer
{
    /**
     * @param  array{name: string, email: string, phone: string, address: string, postcode: string}  $details
     * @return array{customer: Customer, existing: bool}
     */
    public function handle(array $details): array
    {
        $existing = Customer::where('email', mb_strtolower(trim($details['email'])))->first();

        if ($existing !== null) {
            return ['customer' => $existing, 'existing' => true];
        }

        return ['customer' => Customer::create($details), 'existing' => false];
    }
}
