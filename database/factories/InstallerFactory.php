<?php

namespace Database\Factories;

use App\Models\Installer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Installer>
 */
class InstallerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_name' => fake()->company(),
            'contact_name' => fake()->name(),
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => str_replace("\n", ', ', fake()->streetAddress()).', '.fake()->city(),
            'postcode' => fake()->postcode(),
        ];
    }
}
