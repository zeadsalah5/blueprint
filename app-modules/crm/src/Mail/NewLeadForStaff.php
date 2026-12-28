<?php

declare(strict_types=1);

namespace Finishing\Crm\Mail;

use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Crm\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The bell, for whoever has no panel open. Staff mail, so Arabic only, and no name or number in it. */
class NewLeadForStaff extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "طلب جديد {$this->lead->reference}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-lead-staff', with: [
            'url' => LeadResource::getUrl('edit', ['record' => $this->lead], panel: 'admin'),
        ]);
    }
}
