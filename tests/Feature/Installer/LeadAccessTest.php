<?php

use App\Enums\LeadStatus;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->business = Installer::factory()->create();
    $this->otherBusiness = Installer::factory()->create();
    $this->staff = User::factory()->forInstaller($this->business)->staff()->create();
    $this->actingAs($this->staff);
});

it('lists only leads allocated to the user\'s own business', function () {
    $own = Lead::factory()->allocatedTo($this->business, LeadStatus::Contacted)->create();
    Lead::factory()->allocatedTo($this->otherBusiness)->create();
    Lead::factory()->create();

    $this->get('/installer/leads')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('installer/leads/index')
        ->has('leads.data', 1)
        ->where('leads.data.0.id', $own->id));
});

it('filters the list by status', function () {
    $contacted = Lead::factory()->allocatedTo($this->business, LeadStatus::Contacted)->create();
    Lead::factory()->allocatedTo($this->business, LeadStatus::Quoted)->create();

    $this->get('/installer/leads?status=contacted')->assertInertia(fn (Assert $page) => $page
        ->has('leads.data', 1)
        ->where('leads.data.0.id', $contacted->id));
});

it('shows an own lead with its customer details and the next allowed statuses', function () {
    $lead = Lead::factory()->allocatedTo($this->business)->create();

    $this->get("/installer/leads/{$lead->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('installer/leads/show')
        ->where('lead.customer.email', $lead->customer()->firstOrFail()->email)
        ->where('lead.customer.phone', $lead->customer()->firstOrFail()->phone)
        ->where('nextStatuses', [
            ['value' => 'contacted', 'label' => 'Contacted'],
            ['value' => 'rejected', 'label' => 'Rejected'],
        ]));
});

it('answers 404 for another business\'s lead, an unallocated lead and a missing lead', function (string $which) {
    $id = match ($which) {
        'another business' => Lead::factory()->allocatedTo($this->otherBusiness)->create()->id,
        'unallocated' => Lead::factory()->create()->id,
        'missing' => 999999,
    };

    $this->get("/installer/leads/{$id}")->assertNotFound();
    $this->patch("/installer/leads/{$id}/status", ['status' => 'contacted'])->assertNotFound();
})->with(['another business', 'unallocated', 'missing']);

it('leaves another business\'s lead untouched when its status is forged', function () {
    $lead = Lead::factory()->allocatedTo($this->otherBusiness, LeadStatus::Quoted)->create();

    $this->patch("/installer/leads/{$lead->id}/status", ['status' => 'lost'])->assertNotFound();

    expect($lead->fresh()?->status)->toBe(LeadStatus::Quoted);
});

it('moves a lead forward through the installer statuses', function () {
    $lead = Lead::factory()->allocatedTo($this->business)->create();

    foreach (['contacted', 'quoted', 'won'] as $status) {
        $this->patch("/installer/leads/{$lead->id}/status", ['status' => $status])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/installer/leads/{$lead->id}");
        expect($lead->fresh()?->status->value)->toBe($status);
    }
});

it('lets installer admins update status too', function () {
    $this->actingAs(User::factory()->forInstaller($this->business)->admin()->create());
    $lead = Lead::factory()->allocatedTo($this->business)->create();

    $this->patch("/installer/leads/{$lead->id}/status", ['status' => 'rejected'])->assertSessionHasNoErrors();

    expect($lead->fresh()?->status)->toBe(LeadStatus::Rejected)
        ->and($lead->fresh()?->installer_id)->toBe($this->business->id);
});

it('refuses moves outside the installer\'s allowed set', function (LeadStatus $from, string $to) {
    $lead = Lead::factory()->allocatedTo($this->business, $from)->create();

    $this->patch("/installer/leads/{$lead->id}/status", ['status' => $to])->assertSessionHasErrors('status');

    expect($lead->fresh()?->status)->toBe($from);
})->with([
    'skip straight to won' => [LeadStatus::Allocated, 'won'],
    'back to new' => [LeadStatus::Allocated, 'new'],
    'set allocated' => [LeadStatus::Contacted, 'allocated'],
    'go backwards' => [LeadStatus::Quoted, 'contacted'],
    'reject after quoting' => [LeadStatus::Quoted, 'rejected'],
    'not a status' => [LeadStatus::Allocated, 'paid'],
]);

it('refuses any change once a lead is won, lost or rejected', function (LeadStatus $final) {
    $lead = Lead::factory()->allocatedTo($this->business, $final)->create();

    $this->patch("/installer/leads/{$lead->id}/status", ['status' => 'contacted'])->assertForbidden();

    expect($lead->fresh()?->status)->toBe($final);
})->with([LeadStatus::Won, LeadStatus::Lost, LeadStatus::Rejected]);

it('cannot reallocate through the status form', function () {
    $lead = Lead::factory()->allocatedTo($this->business)->create();

    $this->patch("/installer/leads/{$lead->id}/status", [
        'status' => 'contacted',
        'installer_id' => $this->otherBusiness->id,
    ])->assertSessionHasNoErrors();

    expect($lead->fresh()?->installer_id)->toBe($this->business->id);
});

it('loses access to a lead as soon as it is reallocated to another business', function () {
    $lead = Lead::factory()->allocatedTo($this->business)->create();
    $lead->installer()->associate($this->otherBusiness)->save();

    $this->get("/installer/leads/{$lead->id}")->assertNotFound();
});

it('has no routes to create, delete or reallocate leads in the installer portal', function () {
    $lead = Lead::factory()->allocatedTo($this->business)->create();

    $this->post('/installer/leads', [])->assertStatus(405);
    $this->delete("/installer/leads/{$lead->id}")->assertStatus(405);
    $this->put("/installer/leads/{$lead->id}/allocation", ['installer_id' => $this->otherBusiness->id])->assertNotFound();
    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $this->otherBusiness->id])->assertForbidden();

    expect(Lead::find($lead->id)?->installer_id)->toBe($this->business->id);
});

it('shows nothing to an installer user with no business, rather than unallocated leads', function () {
    Lead::factory()->create();
    $orphan = User::factory()->forInstaller()->create();
    $orphan->installer_id = null;

    expect(Lead::visibleTo($orphan)->count())->toBe(0);
});

it('loads the installer lead pages without lazy loading', function () {
    Lead::factory()->count(3)->allocatedTo($this->business)->create();
    $lead = Lead::factory()->allocatedTo($this->business)->create();

    $this->get('/installer/leads')->assertOk();
    $this->get("/installer/leads/{$lead->id}")->assertOk();
});
