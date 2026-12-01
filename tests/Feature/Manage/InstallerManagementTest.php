<?php

use App\Enums\LeadStatus;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function validInstaller(array $overrides = []): array
{
    return [
        'business_name' => 'Sunrise Solar Ltd',
        'contact_name' => 'Amy Lowe',
        'email' => 'Hello@SunriseSolar.example',
        'phone' => '01632 960 123',
        'address' => '1 High Street, Bristol',
        'postcode' => 'bs1  4dj',
        ...$overrides,
    ];
}

dataset('managers', [
    'admin manager' => fn () => User::factory()->manager()->admin()->create(),
    'staff manager' => fn () => User::factory()->manager()->staff()->create(),
]);

it('lists installers with their user and active lead counts', function (User $manager) {
    $installer = Installer::factory()->create(['business_name' => 'Bright Windows Ltd']);
    User::factory()->count(2)->forInstaller($installer)->create();
    Lead::factory()->allocatedTo($installer, LeadStatus::Contacted)->create();
    Lead::factory()->allocatedTo($installer, LeadStatus::Won)->create();

    $this->actingAs($manager)->get('/manage/installers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('manage/installers/index')
            ->has('installers.data', 1)
            ->where('installers.data.0.business_name', 'Bright Windows Ltd')
            ->where('installers.data.0.users_count', 2)
            ->where('installers.data.0.active_leads_count', 1));
})->with('managers');

it('lets admin and staff managers add an installer, normalising email and postcode', function (User $manager) {
    $this->actingAs($manager)->post('/manage/installers', validInstaller())
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $installer = Installer::sole();
    expect($installer->business_name)->toBe('Sunrise Solar Ltd')
        ->and($installer->email)->toBe('hello@sunrisesolar.example')
        ->and($installer->postcode)->toBe('BS1 4DJ');
})->with('managers');

it('explains each invalid field', function () {
    $this->actingAs(User::factory()->manager()->create())
        ->from('/manage/installers/create')
        ->post('/manage/installers', [
            'business_name' => '',
            'contact_name' => '',
            'email' => 'not-an-email',
            'phone' => 'call me',
            'address' => '',
            'postcode' => 'NOT A POSTCODE',
        ])
        ->assertRedirect('/manage/installers/create')
        ->assertSessionHasErrors([
            'business_name', 'contact_name', 'email', 'phone', 'address',
            'postcode' => 'The postcode must be a valid UK postcode, for example SO14 3JX.',
        ]);

    expect(Installer::count())->toBe(0);
});

it('updates an installer', function (User $manager) {
    $installer = Installer::factory()->create();

    $this->actingAs($manager)
        ->put("/manage/installers/{$installer->id}", validInstaller(['business_name' => 'Renamed Ltd']))
        ->assertRedirect("/manage/installers/{$installer->id}");

    expect($installer->fresh()?->business_name)->toBe('Renamed Ltd');
})->with('managers');

it('shows the profile with its own users and allocated leads only', function () {
    $installer = Installer::factory()->create();
    $other = Installer::factory()->create();
    User::factory()->forInstaller($installer)->admin()->create(['name' => 'Own User']);
    User::factory()->forInstaller($other)->create(['name' => 'Other User']);
    $ownLead = Lead::factory()->allocatedTo($installer, LeadStatus::Quoted)->create(['product' => 'Doors']);
    Lead::factory()->allocatedTo($other)->create();
    Lead::factory()->create();

    $this->actingAs(User::factory()->manager()->create())
        ->get("/manage/installers/{$installer->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('manage/installers/show')
            ->where('installer.id', $installer->id)
            ->has('users', 1)
            ->where('users.0.name', 'Own User')
            ->where('users.0.role', 'Admin')
            ->has('leads', 1)
            ->where('leads.0.id', $ownLead->id)
            ->where('leads.0.product', 'Doors')
            ->where('leads.0.status', ['value' => 'quoted', 'label' => 'Quoted']));
});

it('deletes an installer: open leads go back to new, won and lost keep their installer', function (User $manager) {
    $installer = Installer::factory()->create();
    $open = collect([LeadStatus::Allocated, LeadStatus::Contacted, LeadStatus::Quoted, LeadStatus::Rejected])
        ->map(fn (LeadStatus $status) => Lead::factory()->allocatedTo($installer, $status)->create());
    $won = Lead::factory()->allocatedTo($installer, LeadStatus::Won)->create();
    $lost = Lead::factory()->allocatedTo($installer, LeadStatus::Lost)->create();

    $this->actingAs($manager)->delete("/manage/installers/{$installer->id}")
        ->assertRedirect('/manage/installers');

    expect(Installer::find($installer->id))->toBeNull()
        ->and(Installer::withTrashed()->find($installer->id))->not->toBeNull();

    $open->each(function (Lead $lead) {
        $lead->refresh();
        expect($lead->status)->toBe(LeadStatus::New)->and($lead->installer_id)->toBeNull();
    });

    expect($won->fresh()?->status)->toBe(LeadStatus::Won)
        ->and($won->fresh()?->installer_id)->toBe($installer->id)
        ->and($lost->fresh()?->installer_id)->toBe($installer->id);
})->with('managers');

it('answers 404 for a deleted installer', function () {
    $installer = Installer::factory()->create();
    $installer->delete();

    $this->actingAs(User::factory()->manager()->create())
        ->get("/manage/installers/{$installer->id}")
        ->assertNotFound();
});

it('stops users of a deleted installer from logging in', function () {
    $installer = Installer::factory()->create();
    $user = User::factory()->forInstaller($installer)->create();
    $installer->delete();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Your installer business no longer has access to this system.']);

    $this->assertGuest();
});

it('gives the normal login error for a wrong password, even for a deleted installer\'s user', function () {
    $installer = Installer::factory()->create();
    $user = User::factory()->forInstaller($installer)->create();
    $installer->delete();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
});

it('refuses installer users before validating, so they learn nothing from error messages', function (string $role) {
    $this->actingAs(User::factory()->forInstaller()->{$role}()->create())
        ->post('/manage/installers', [])
        ->assertForbidden();

    expect(Installer::count())->toBe(1);
})->with(['admin', 'staff']);

it('loads the profile without lazy loading', function () {
    $installer = Installer::factory()->create();
    Lead::factory()->count(3)->allocatedTo($installer)->create();
    User::factory()->count(2)->forInstaller($installer)->create();

    $this->actingAs(User::factory()->manager()->create())
        ->get("/manage/installers/{$installer->id}")
        ->assertOk();
});

it('opens the add and edit installer pages', function () {
    $installer = Installer::factory()->create();
    $this->actingAs(User::factory()->manager()->create());

    $this->get('/manage/installers/create')->assertOk()->assertInertia(fn (Assert $page) => $page->component('manage/installers/form')->where('installer', null));
    $this->get("/manage/installers/{$installer->id}/edit")->assertOk()->assertInertia(fn (Assert $page) => $page->where('installer.id', $installer->id));
});
