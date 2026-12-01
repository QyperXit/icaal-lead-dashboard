<?php

use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Installer;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\LeadAllocated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->actingAs(User::factory()->manager()->staff()->create());
});

it('emails the installer when a lead is allocated to them', function () {
    $lead = Lead::factory()->create();
    $installer = Installer::factory()->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $installer->id])->assertSessionHasNoErrors();

    Notification::assertSentTo($installer, LeadAllocated::class, fn (LeadAllocated $notification) => $notification->lead->is($lead));
    Notification::assertCount(1);
});

it('emails only the new installer when a lead is reallocated', function () {
    $old = Installer::factory()->create();
    $new = Installer::factory()->create();
    $lead = Lead::factory()->allocatedTo($old, LeadStatus::Contacted)->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $new->id])->assertSessionHasNoErrors();

    Notification::assertSentTo($new, LeadAllocated::class);
    Notification::assertNotSentTo($old, LeadAllocated::class);
});

it('refuses to allocate a lead to the installer it already has, and sends nothing', function () {
    $installer = Installer::factory()->create(['business_name' => 'Bright Windows Ltd']);
    $lead = Lead::factory()->allocatedTo($installer, LeadStatus::Quoted)->create();

    $this->put("/manage/leads/{$lead->id}/allocation", ['installer_id' => $installer->id])
        ->assertSessionHasErrors(['installer_id' => 'This lead is already allocated to Bright Windows Ltd.']);

    expect($lead->fresh()?->status)->toBe(LeadStatus::Quoted);
    Notification::assertNothingSent();
});

it('sends nothing when a lead is unallocated or a won lead is refused', function () {
    $installer = Installer::factory()->create();
    $open = Lead::factory()->allocatedTo($installer)->create();
    $won = Lead::factory()->allocatedTo($installer, LeadStatus::Won)->create();

    $this->delete("/manage/leads/{$open->id}/allocation")->assertSessionHasNoErrors();
    $this->put("/manage/leads/{$won->id}/allocation", ['installer_id' => Installer::factory()->create()->id])
        ->assertSessionHasErrors('installer_id');

    Notification::assertNothingSent();
});

it('queues the email and sends it only after the allocation is saved', function () {
    $notification = new LeadAllocated(Lead::factory()->create());

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->afterCommit)->toBeTrue();
});

it('writes an email with the lead, a link to it, and no contact details', function () {
    $customer = Customer::factory()->create([
        'name' => 'Jo Bloggs',
        'postcode' => 'BA1 1AA',
        'email' => 'jo.private@example.com',
        'phone' => '07700 900123',
    ]);
    $installer = Installer::factory()->create(['business_name' => 'Bright Windows Ltd', 'contact_name' => 'Sarah Hughes']);
    $lead = Lead::factory()->for($customer)->allocatedTo($installer)->create(['product' => 'Windows']);

    $mail = (new LeadAllocated($lead))->toMail($installer);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('New lead: Windows in BA1 1AA')
        ->and($mail->actionUrl)->toBe(route('installer.leads.show', $lead->id))
        ->and($html)->toContain('Hello Sarah Hughes')
        ->toContain('Bright Windows Ltd')
        ->toContain('Jo Bloggs, BA1 1AA')
        ->not->toContain('jo.private@example.com')
        ->not->toContain('07700 900123');
});

it('addresses the email to the installer business inbox', function () {
    $installer = Installer::factory()->create(['email' => 'office@brightwindows.example']);

    expect($installer->routeNotificationFor('mail'))->toBe('office@brightwindows.example');
});
