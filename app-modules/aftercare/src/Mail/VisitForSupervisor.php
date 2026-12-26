<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Mail;

use Finishing\Aftercare\Models\MaintenanceVisit;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VisitForSupervisor extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /** @param 'scheduled'|'moved'|'cancelled' $kind */
    public function __construct(public MaintenanceVisit $visit, public string $kind) {}

    public function envelope(): Envelope
    {
        $words = ['scheduled' => 'زيارة صيانة جديدة', 'moved' => 'ميعاد زيارة صيانة اتغيّر', 'cancelled' => 'زيارة صيانة اتلغت'][$this->kind];

        return new Envelope(subject: $words.' — '.$this->visit->request->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.visit-supervisor', with: ['url' => route('filament.field.app')]);
    }
}
