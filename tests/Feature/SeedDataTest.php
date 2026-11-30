<?php

use App\Enums\LeadStatus;
use App\Enums\Portal;
use App\Enums\Role;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('seeds a login for every user type and role, all with the password "password"', function (string $email, Portal $portal, Role $role, ?string $business) {
    $user = User::with('installer')->where('email', $email)->firstOrFail();

    expect($user->portal)->toBe($portal)
        ->and($user->role)->toBe($role)
        ->and($user->installer?->business_name)->toBe($business)
        ->and(Hash::check('password', $user->password))->toBeTrue();
})->with([
    ['manager.admin@example.com', Portal::Management, Role::Admin, null],
    ['manager.staff@example.com', Portal::Management, Role::Staff, null],
    ['bright.admin@example.com', Portal::Installer, Role::Admin, 'Bright Windows Ltd'],
    ['bright.staff@example.com', Portal::Installer, Role::Staff, 'Bright Windows Ltd'],
    ['northern.admin@example.com', Portal::Installer, Role::Admin, 'Northern Roofing Co'],
    ['northern.staff@example.com', Portal::Installer, Role::Staff, 'Northern Roofing Co'],
]);

it('seeds two installer businesses', function () {
    expect(Installer::pluck('business_name')->all())->toBe(['Bright Windows Ltd', 'Northern Roofing Co']);
});

it('seeds leads in every status, with only new leads unallocated', function () {
    $statuses = Lead::distinct()->pluck('status')->map->value->sort()->values()->all();

    expect($statuses)->toBe(collect(LeadStatus::cases())->map->value->sort()->values()->all())
        ->and(Lead::whereNull('installer_id')->where('status', '!=', LeadStatus::New)->count())->toBe(0)
        ->and(Lead::whereNotNull('installer_id')->where('status', LeadStatus::New)->count())->toBe(0);
});

it('seeds a repeat customer with two leads', function () {
    expect(Lead::whereRelation('customer', 'email', 'jo.repeat@example.com')->count())->toBe(2);
});
