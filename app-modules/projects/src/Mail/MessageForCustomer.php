<?php

declare(strict_types=1);

namespace Finishing\Projects\Mail;

use Finishing\Projects\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the customer that their project manager wrote. The words stay behind the sign-in. */
class MessageForCustomer extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Project $project) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('portal.mail.messageSubject', ['reference' => $this->project->reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.project-message', with: ['url' => route('filament.portal.project', $this->project->ulid).'#messages']);
    }
}
