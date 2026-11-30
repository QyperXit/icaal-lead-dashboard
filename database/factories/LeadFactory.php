<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Installer;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'installer_id' => null,
            'product' => fake()->randomElement(['Windows', 'Doors', 'Conservatory', 'Roofline', 'Solar panels']),
            'notes' => fake()->optional()->sentence(),
            'source' => fake()->randomElement(['Website form', 'Phone call', 'Show home']),
            'received_at' => fake()->dateTimeBetween('-30 days'),
            'status' => LeadStatus::New,
        ];
    }

    public function allocatedTo(Installer $installer, LeadStatus $status = LeadStatus::Allocated): static
    {
        return $this->state(fn (array $attributes) => [
            'installer_id' => $installer,
            'status' => $status,
        ]);
    }
}
