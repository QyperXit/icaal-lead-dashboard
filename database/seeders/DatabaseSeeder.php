<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Every user type and role, two installer businesses, and leads in every status.
     * All seeded users have the password "password".
     */
    public function run(): void
    {
        User::factory()->manager()->admin()->create(['name' => 'Maya Patel', 'email' => 'manager.admin@example.com']);
        User::factory()->manager()->staff()->create(['name' => 'Tom Reed', 'email' => 'manager.staff@example.com']);

        $bright = Installer::factory()->create([
            'business_name' => 'Bright Windows Ltd',
            'contact_name' => 'Sarah Hughes',
            'email' => 'office@brightwindows.example',
            'phone' => '023 8000 1001',
            'address' => '12 Ocean Way, Southampton',
            'postcode' => 'SO14 3JX',
        ]);
        User::factory()->forInstaller($bright)->admin()->create(['name' => 'Sarah Hughes', 'email' => 'bright.admin@example.com']);
        User::factory()->forInstaller($bright)->staff()->create(['name' => 'Ollie Grant', 'email' => 'bright.staff@example.com']);

        $northern = Installer::factory()->create([
            'business_name' => 'Northern Roofing Co',
            'contact_name' => 'Dan Whitfield',
            'email' => 'hello@northernroofing.example',
            'phone' => '0113 496 0002',
            'address' => '4 Kirkgate, Leeds',
            'postcode' => 'LS2 7DJ',
        ]);
        User::factory()->forInstaller($northern)->admin()->create(['name' => 'Dan Whitfield', 'email' => 'northern.admin@example.com']);
        User::factory()->forInstaller($northern)->staff()->create(['name' => 'Priya Shah', 'email' => 'northern.staff@example.com']);

        Lead::factory()->count(4)->create();

        foreach ([LeadStatus::Allocated, LeadStatus::Contacted, LeadStatus::Quoted, LeadStatus::Won, LeadStatus::Lost, LeadStatus::Rejected] as $status) {
            Lead::factory()->allocatedTo($bright, $status)->create();
        }

        foreach ([LeadStatus::Allocated, LeadStatus::Allocated, LeadStatus::Contacted, LeadStatus::Quoted, LeadStatus::Won] as $status) {
            Lead::factory()->allocatedTo($northern, $status)->create();
        }

        LeadSource::register('demo-website', 'demo-intake-key-local-only');

        $repeatCustomer = Customer::factory()->create(['name' => 'Jo Repeat', 'email' => 'jo.repeat@example.com']);
        Lead::factory()->for($repeatCustomer)->create(['product' => 'Conservatory']);
        Lead::factory()->for($repeatCustomer)->allocatedTo($bright, LeadStatus::Won)->create(['product' => 'Windows']);
    }
}
