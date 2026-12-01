<?php

use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\LeadSource;
use Illuminate\Support\Facades\Artisan;

function intakePayload(array $overrides = []): array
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
        'notes' => 'Six windows, would like a quote.',
    ], $overrides);
}

beforeEach(function () {
    ['key' => $this->key] = LeadSource::register('main-website');
});

it('creates the customer and a new, unallocated lead, and answers 201', function () {
    $this->freezeTime();

    $response = $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => $this->key]);

    $lead = Lead::with('customer')->sole();
    $response->assertCreated()->assertExactJson(['data' => [
        'id' => $lead->id,
        'status' => 'new',
        'received_at' => now()->toIso8601String(),
    ]]);
    expect($lead->status)->toBe(LeadStatus::New)
        ->and($lead->installer_id)->toBeNull()
        ->and($lead->source)->toBe('main-website')
        ->and($lead->product)->toBe('Windows')
        ->and($lead->customer->email)->toBe('jo.bloggs@example.com')
        ->and($lead->customer->postcode)->toBe('BA1 1AA');
});

it('does not echo customer details back', function () {
    $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => $this->key])
        ->assertCreated()
        ->assertJsonMissingPath('data.customer');
});

it('ignores status, installer, source and date received sent in the body', function () {
    $installer = Installer::factory()->create();

    $this->postJson('/api/leads', intakePayload([
        'status' => 'won',
        'installer_id' => $installer->id,
        'source' => 'someone-else',
        'received_at' => '2020-01-01 00:00:00',
    ]), ['X-Api-Key' => $this->key])->assertCreated();

    $lead = Lead::sole();
    expect($lead->status)->toBe(LeadStatus::New)
        ->and($lead->installer_id)->toBeNull()
        ->and($lead->source)->toBe('main-website')
        ->and($lead->received_at->isToday())->toBeTrue();
});

it('reuses a known customer by email and never overwrites their details', function () {
    $customer = Customer::factory()->create(['email' => 'jo.bloggs@example.com', 'address' => 'Original address']);

    $this->postJson('/api/leads', intakePayload(['customer' => ['address' => 'Changed by a stranger']]), ['X-Api-Key' => $this->key])
        ->assertCreated();

    expect(Customer::count())->toBe(1)
        ->and($customer->fresh()?->address)->toBe('Original address')
        ->and(Lead::sole()->customer_id)->toBe($customer->id);
});

it('answers 422 with a clear message for each invalid field, and saves nothing', function () {
    $this->postJson('/api/leads', [
        'customer' => ['name' => '', 'email' => 'not-an-email', 'phone' => 'call me', 'address' => '', 'postcode' => 'NOPE'],
        'product' => '',
    ], ['X-Api-Key' => $this->key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'customer.name' => 'The customer name field is required.',
            'customer.email' => 'The customer email field must be a valid email address.',
            'customer.phone' => 'The customer phone may only contain digits, spaces, +, ( ) and -.',
            'customer.address',
            'customer.postcode' => 'The customer postcode must be a valid UK postcode, for example SO14 3JX.',
            'product' => 'The product field is required.',
        ]);

    expect(Lead::count())->toBe(0)->and(Customer::count())->toBe(0);
});

it('answers 422 for a missing customer', function () {
    $this->postJson('/api/leads', ['product' => 'Doors'], ['X-Api-Key' => $this->key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['customer']);
});

it('answers in JSON even when the caller forgets the Accept header', function () {
    $this->post('/api/leads', ['product' => ''], ['X-Api-Key' => $this->key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['product']);
});

it('answers 401 without a valid key, and saves nothing', function (?string $key) {
    $headers = $key === null ? [] : ['X-Api-Key' => $key];

    $this->postJson('/api/leads', intakePayload(), $headers)
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Missing or invalid API key. Send it in the X-Api-Key header.']);

    expect(Lead::count())->toBe(0);
})->with([
    'no key' => [null],
    'empty key' => [''],
    'wrong key' => ['lk_this-is-not-a-real-key'],
]);

it('answers 429 after 30 requests a minute from one address, even with wrong keys', function () {
    foreach (range(1, 30) as $attempt) {
        $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => 'wrong'])->assertUnauthorized();
    }

    $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => $this->key])->assertTooManyRequests();

    expect(Lead::count())->toBe(0);
});

it('stores only a hash of the key and records when it was last used', function () {
    $source = LeadSource::where('name', 'main-website')->sole();

    expect($source->key_hash)->not->toBe($this->key)
        ->and($source->key_hash)->toBe(hash('sha256', $this->key))
        ->and($source->last_used_at)->toBeNull();

    $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => $this->key])->assertCreated();

    expect($source->fresh()?->last_used_at)->not->toBeNull();
});

it('creates a source from the command line with a key that works', function () {
    Artisan::call('intake:create-source', ['name' => 'partner-form']);
    preg_match('/(lk_\w{40})/', Artisan::output(), $match);

    expect($match)->toHaveKey(1);

    $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => $match[1]])->assertCreated();
    expect(Lead::sole()->source)->toBe('partner-form');
});

it('refuses to create two sources with the same name', function () {
    $this->artisan('intake:create-source', ['name' => 'main-website'])->assertFailed();
});

it('seeds a demo source whose documented key works', function () {
    $this->seed();

    $this->postJson('/api/leads', intakePayload(), ['X-Api-Key' => 'demo-intake-key-local-only'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'new');
});
