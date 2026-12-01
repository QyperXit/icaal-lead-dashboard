<?php

use App\Enums\LeadStatus;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->manager()->staff()->create()));

it('allocates an unallocated lead, which sets it to allocated', function () {
    $lead = Lead::factory()->create();
    $installer = Installer::factory()->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $installer->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect("/manage/leads/{$lead->id}");

    $lead->refresh();
    expect($lead->installer_id)->toBe($installer->id)->and($lead->status)->toBe(LeadStatus::Allocated);
});

it('reallocates an in-progress lead, which starts it again at allocated', function () {
    $lead = Lead::factory()->allocatedTo(Installer::factory()->create(), LeadStatus::Quoted)->create();
    $newInstaller = Installer::factory()->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $newInstaller->id])->assertSessionHasNoErrors();

    $lead->refresh();
    expect($lead->installer_id)->toBe($newInstaller->id)->and($lead->status)->toBe(LeadStatus::Allocated);
});

it('reallocates a rejected lead to another installer', function () {
    $lead = Lead::factory()->allocatedTo(Installer::factory()->create(), LeadStatus::Rejected)->create();
    $newInstaller = Installer::factory()->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $newInstaller->id])->assertSessionHasNoErrors();

    expect($lead->fresh()?->status)->toBe(LeadStatus::Allocated);
});

it('unallocates a lead, which sets it back to new', function () {
    $lead = Lead::factory()->allocatedTo(Installer::factory()->create(), LeadStatus::Contacted)->create();

    $this->delete("/manage/leads/{$lead->id}/allocation")->assertSessionHasNoErrors();

    $lead->refresh();
    expect($lead->installer_id)->toBeNull()->and($lead->status)->toBe(LeadStatus::New);
});

it('refuses to move won or lost leads', function (LeadStatus $status) {
    $original = Installer::factory()->create();
    $lead = Lead::factory()->allocatedTo($original, $status)->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => Installer::factory()->create()->id])
        ->assertSessionHasErrors('installer_id');
    $this->delete("/manage/leads/{$lead->id}/allocation")->assertSessionHasErrors('installer_id');

    $lead->refresh();
    expect($lead->installer_id)->toBe($original->id)->and($lead->status)->toBe($status);
})->with([LeadStatus::Won, LeadStatus::Lost]);

it('refuses a deleted or unknown installer', function () {
    $lead = Lead::factory()->create();
    $deleted = Installer::factory()->create();
    $deleted->delete();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $deleted->id])
        ->assertSessionHasErrors(['installer_id' => 'Choose an installer from the list.']);
    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => 999999])
        ->assertSessionHasErrors('installer_id');
    $this->put("/manage/leads/{$lead->id}/allocation", [])
        ->assertSessionHasErrors(['installer_id' => 'Choose an installer.']);

    expect($lead->fresh()?->installer_id)->toBeNull();
});

it('refuses installer users, even for their own business\'s lead', function () {
    $installer = Installer::factory()->create();
    $lead = Lead::factory()->allocatedTo($installer)->create();
    $this->actingAs(User::factory()->forInstaller($installer)->admin()->create());

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => Installer::factory()->create()->id])->assertForbidden();
    $this->delete("/manage/leads/{$lead->id}/allocation")->assertForbidden();

    expect($lead->fresh()?->installer_id)->toBe($installer->id);
});
