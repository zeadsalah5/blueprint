<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Mail;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Filament\Resources\MaintenanceRequestResource;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells whoever runs the project that a request needs them. Staff mail, so Arabic only. */
class MaintenanceForStaff extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public MaintenanceRequest $request, public AftercareNews $news) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->news->label().' — '.$this->request->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.maintenance-staff', with: [
            'url' => MaintenanceRequestResource::getUrl('view', ['record' => $this->request], panel: 'admin'),
        ]);
    }
}
