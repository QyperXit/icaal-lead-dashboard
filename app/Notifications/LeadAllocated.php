<?php

namespace App\Notifications;

use App\Models\Installer;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an installer business that a lead was allocated to it. Queued, and only sent once the
 * allocation is committed. It holds the product, the customer's name and postcode and a link;
 * full contact details stay behind the login.
 */
class LeadAllocated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lead $lead)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(Installer $installer): array
    {
        return ['mail'];
    }

    public function toMail(Installer $installer): MailMessage
    {
        $lead = $this->lead->loadMissing('customer');

        return (new MailMessage)
            ->subject("New lead: {$lead->product} in {$lead->customer->postcode}")
            ->greeting("Hello {$installer->contact_name},")
            ->line("A new lead has been allocated to {$installer->business_name}.")
            ->line("Product or service: {$lead->product}")
            ->line("Customer: {$lead->customer->name}, {$lead->customer->postcode}")
            ->action('View the lead', route('installer.leads.show', $lead->id))
            ->line('Log in to see the customer\'s contact details and update the lead as you progress it.');
    }
}
