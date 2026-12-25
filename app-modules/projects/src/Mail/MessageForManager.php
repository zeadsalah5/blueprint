<?php

declare(strict_types=1);

namespace Finishing\Projects\Mail;

use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the project manager that the customer wrote. Staff mail, so Arabic only. */
class MessageForManager extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Project $project) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'رسالة جديدة من العميل — '.$this->project->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.project-message-manager', with: ['url' => ProjectResource::getUrl('view', ['record' => $this->project], panel: 'admin')]);
    }
}
