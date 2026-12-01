<?php

use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function validLead(array $overrides = []): array
{
    return array_replace_recursive([
        'customer' => [
            'name' => 'Jo Bloggs',
            'email' => 'Jo.Bloggs@Example.com',
            'phone' => '07700 900123',
            'address' => '5 Elm Road, Bath',
            'postcode' => 'ba1 1aa',
        ],
        'product' => 'Windows',
        'notes' => 'Wants a quote for six windows.',
        'source' => 'Phone call',
        'received_at' => now()->subDay()->format('Y-m-d\TH:i'),
    ], $overrides);
}

beforeEach(fn () => $this->actingAs(User::factory()->manager()->staff()->create()));

it('lists leads with customer, installer and status', function () {
    $installer = Installer::factory()->create(['business_name' => 'Bright Windows Ltd']);
    Lead::factory()->allocatedTo($installer, LeadStatus::Quoted)->create();

    $this->get('/manage/leads')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('manage/leads/index')
        ->has('leads.data', 1)
        ->where('leads.data.0.installer', 'Bright Windows Ltd')
        ->where('leads.data.0.status', ['value' => 'quoted', 'label' => 'Quoted']));
});

it('filters leads by status, by installer, by unallocated, and by both', function () {
    $bright = Installer::factory()->create();
    $northern = Installer::factory()->create();
    $brightQuoted = Lead::factory()->allocatedTo($bright, LeadStatus::Quoted)->create();
    $brightWon = Lead::factory()->allocatedTo($bright, LeadStatus::Won)->create();
    $northernQuoted = Lead::factory()->allocatedTo($northern, LeadStatus::Quoted)->create();
    $unallocated = Lead::factory()->create();

    $ids = fn (string $query) => collect($this->get("/manage/leads?{$query}")->viewData('page')['props']['leads']['data'])
        ->pluck('id')->sort()->values()->all();

    expect($ids('status=quoted'))->toBe([$brightQuoted->id, $northernQuoted->id])
        ->and($ids("installer={$bright->id}"))->toBe([$brightQuoted->id, $brightWon->id])
        ->and($ids('installer=unallocated'))->toBe([$unallocated->id])
        ->and($ids("status=quoted&installer={$bright->id}"))->toBe([$brightQuoted->id]);
});

it('keeps the filters in pagination links', function () {
    Lead::factory()->count(25)->create();

    $this->get('/manage/leads?status=new')->assertInertia(fn (Assert $page) => $page
        ->where('leads.next_page_url', fn (string $url) => str_contains($url, 'status=new')));
});

it('rejects filters that are not real statuses or installers', function () {
    $this->get('/manage/leads?status=paid')->assertSessionHasErrors('status');
    $this->get('/manage/leads?installer=999999')->assertSessionHasErrors('installer');
});

it('adds a lead and a new customer, with the lead new and unallocated', function () {
    $this->post('/manage/leads', validLead())->assertSessionHasNoErrors()->assertRedirect();

    $lead = Lead::with('customer')->sole();
    expect($lead->status)->toBe(LeadStatus::New)
        ->and($lead->installer_id)->toBeNull()
        ->and($lead->product)->toBe('Windows')
        ->and($lead->customer->email)->toBe('jo.bloggs@example.com')
        ->and($lead->customer->postcode)->toBe('BA1 1AA');
});

it('ignores status and installer sent with a new lead', function () {
    $installer = Installer::factory()->create();

    $this->post('/manage/leads', validLead(['status' => 'won', 'installer_id' => $installer->id]))
        ->assertSessionHasNoErrors();

    $lead = Lead::sole();
    expect($lead->status)->toBe(LeadStatus::New)->and($lead->installer_id)->toBeNull();
});

it('reuses an existing customer by email and keeps their stored details', function () {
    $customer = Customer::factory()->create(['email' => 'jo.bloggs@example.com', 'address' => 'Original address']);

    $this->post('/manage/leads', validLead(['customer' => ['address' => 'Changed by a stranger']]))
        ->assertSessionHasNoErrors();

    expect(Customer::count())->toBe(1)
        ->and($customer->fresh()?->address)->toBe('Original address')
        ->and(Lead::sole()->customer_id)->toBe($customer->id);
});

it('explains each invalid field on a new lead', function () {
    $this->from('/manage/leads/create')->post('/manage/leads', [
        'customer' => ['name' => '', 'email' => 'nope', 'phone' => 'call me', 'address' => '', 'postcode' => 'XX'],
        'product' => '',
        'source' => '',
        'received_at' => now()->addDay()->format('Y-m-d\TH:i'),
    ])->assertSessionHasErrors([
        'customer.name', 'customer.email', 'customer.phone', 'customer.address', 'customer.postcode',
        'product', 'source', 'received_at',
    ]);

    expect(Lead::count())->toBe(0)->and(Customer::count())->toBe(0);
});

it('shows a lead with its customer and the customer\'s other leads', function () {
    $customer = Customer::factory()->create(['name' => 'Jo Repeat']);
    $lead = Lead::factory()->for($customer)->create();
    $other = Lead::factory()->for($customer)->create();

    $this->get("/manage/leads/{$lead->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('manage/leads/show')
        ->where('lead.customer.name', 'Jo Repeat')
        ->has('otherLeads', 1)
        ->where('otherLeads.0.id', $other->id));
});

it('updates the lead and its customer', function () {
    $installer = Installer::factory()->create();
    $lead = Lead::factory()->allocatedTo($installer)->create();

    $this->put("/manage/leads/{$lead->id}", validLead(['product' => 'Doors', 'status' => 'contacted', 'customer' => ['name' => 'Jo Renamed']]))
        ->assertSessionHasNoErrors()
        ->assertRedirect("/manage/leads/{$lead->id}");

    $lead->refresh();
    expect($lead->product)->toBe('Doors')
        ->and($lead->status)->toBe(LeadStatus::Contacted)
        ->and($lead->installer_id)->toBe($installer->id)
        ->and($lead->customer()->firstOrFail()->name)->toBe('Jo Renamed');
});

it('keeps status in step with allocation when a manager edits a lead', function (bool $allocated, string $status, bool $allowed) {
    $lead = $allocated
        ? Lead::factory()->allocatedTo(Installer::factory()->create())->create()
        : Lead::factory()->create();

    $response = $this->put("/manage/leads/{$lead->id}", validLead(['status' => $status]));

    $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('status');
})->with([
    'unallocated lead stays new' => [false, 'new', true],
    'unallocated lead cannot be won' => [false, 'won', false],
    'unallocated lead cannot be allocated by status' => [false, 'allocated', false],
    'allocated lead can be won' => [true, 'won', true],
    'allocated lead cannot go back to new' => [true, 'new', false],
]);

it('ignores an installer sent with the edit form', function () {
    $lead = Lead::factory()->create();
    $installer = Installer::factory()->create();

    $this->put("/manage/leads/{$lead->id}", validLead(['status' => 'new', 'installer_id' => $installer->id]))
        ->assertSessionHasNoErrors();

    expect($lead->fresh()?->installer_id)->toBeNull();
});

it('refuses an email that another customer already uses', function () {
    Customer::factory()->create(['email' => 'taken@example.com']);
    $lead = Lead::factory()->create();

    $this->put("/manage/leads/{$lead->id}", validLead(['status' => 'new', 'customer' => ['email' => 'Taken@Example.com']]))
        ->assertSessionHasErrors(['customer.email' => 'Another customer already uses this email.']);
});

it('deletes a lead and keeps the customer', function () {
    $lead = Lead::factory()->create();

    $this->delete("/manage/leads/{$lead->id}")->assertRedirect('/manage/leads');

    expect(Lead::count())->toBe(0)->and(Customer::count())->toBe(1);
});

it('loads the lead list and lead page without lazy loading', function () {
    $installer = Installer::factory()->create();
    Lead::factory()->count(3)->allocatedTo($installer)->create();
    $lead = Lead::factory()->allocatedTo($installer)->create();
    $installer->delete();

    $this->get('/manage/leads')->assertOk();
    $this->get("/manage/leads/{$lead->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('lead.installer.deleted', true));
});

it('refuses installer users before validating', function () {
    $this->actingAs(User::factory()->forInstaller()->admin()->create())
        ->post('/manage/leads', [])
        ->assertForbidden();
});

it('opens the add and edit lead pages', function () {
    $lead = Lead::factory()->create();

    $this->get('/manage/leads/create')->assertOk()->assertInertia(fn (Assert $page) => $page->component('manage/leads/form')->where('lead', null));
    $this->get("/manage/leads/{$lead->id}/edit")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('lead.id', $lead->id)
        ->where('statusOptions', [['value' => 'new', 'label' => 'New']]));
});
