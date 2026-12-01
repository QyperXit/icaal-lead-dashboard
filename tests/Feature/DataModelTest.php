<?php

use App\Enums\LeadStatus;
use App\Enums\Portal;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\QueryException;

it('links installers, their users and their leads', function () {
    $installer = Installer::factory()->create();
    $user = User::factory()->forInstaller($installer)->admin()->create();
    $lead = Lead::factory()->allocatedTo($installer)->create();

    expect($installer->users()->pluck('id')->all())->toBe([$user->id])
        ->and($installer->leads()->pluck('id')->all())->toBe([$lead->id])
        ->and($user->installer()->first()?->id)->toBe($installer->id)
        ->and($lead->installer()->first()?->id)->toBe($installer->id);
});

it('links every lead to a customer, and a customer can have several leads', function () {
    $customer = Customer::factory()->create();
    Lead::factory()->count(2)->for($customer)->create();

    expect($customer->leads()->count())->toBe(2);
});

it('casts portal, role and status to enums', function () {
    $user = User::factory()->forInstaller()->staff()->create()->fresh();
    $lead = Lead::factory()->create()->fresh();

    expect($user->portal)->toBe(Portal::Installer)
        ->and($user->role)->toBe(Role::Staff)
        ->and($lead->status)->toBe(LeadStatus::New);
});

it('ignores portal, role and installer_id when mass-assigned', function () {
    $installer = Installer::factory()->create();
    $user = User::factory()->manager()->staff()->create();

    $user->fill([
        'name' => 'Renamed',
        'portal' => 'installer',
        'role' => 'admin',
        'installer_id' => $installer->id,
    ])->save();

    $user->refresh();
    expect($user->name)->toBe('Renamed')
        ->and($user->portal)->toBe(Portal::Management)
        ->and($user->role)->toBe(Role::Staff)
        ->and($user->installer_id)->toBeNull();
});

it('ignores status, installer_id and customer_id when mass-assigned to a lead', function () {
    $installer = Installer::factory()->create();
    $otherCustomer = Customer::factory()->create();
    $lead = Lead::factory()->create();

    $lead->fill([
        'product' => 'Doors',
        'status' => 'won',
        'installer_id' => $installer->id,
        'customer_id' => $otherCustomer->id,
    ])->save();

    $lead->refresh();
    expect($lead->product)->toBe('Doors')
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->installer_id)->toBeNull()
        ->and($lead->customer_id)->not->toBe($otherCustomer->id);
});

it('stores customer emails in lower case so repeat enquiries match', function () {
    $customer = Customer::factory()->create(['email' => '  Jo.Smith@Example.COM ']);

    expect($customer->fresh()?->email)->toBe('jo.smith@example.com');
});

it('keeps the installer on a lead after the installer is soft-deleted', function () {
    $installer = Installer::factory()->create(['business_name' => 'Gone Ltd']);
    $lead = Lead::factory()->allocatedTo($installer, LeadStatus::Won)->create();

    $installer->delete();

    expect(Installer::find($installer->id))->toBeNull()
        ->and($lead->fresh()?->installer()->first()?->business_name)->toBe('Gone Ltd');
});

it('refuses to hard-delete a customer who still has leads', function () {
    $lead = Lead::factory()->create();

    $lead->customer()->firstOrFail()->delete();
})->throws(QueryException::class);

it('refuses to hard-delete an installer that still has users or leads', function () {
    $installer = Installer::factory()->create();
    User::factory()->forInstaller($installer)->create();

    $installer->forceDelete();
})->throws(QueryException::class);

it('generates single-line addresses, so they fit a text input', function () {
    $addresses = [
        ...Customer::factory()->count(30)->make()->pluck('address'),
        ...Installer::factory()->count(30)->make()->pluck('address'),
    ];

    expect(collect($addresses)->filter(fn (string $address) => str_contains($address, "\n")))->toBeEmpty();
});
