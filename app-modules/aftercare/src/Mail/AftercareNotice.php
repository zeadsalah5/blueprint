<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the customer about their warranty or a repair. A price stays behind the sign-in. */
class AftercareNotice extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  'warranty'|'priced'|'scheduled'|'moved'|'done'|'cancelled'  $kind
     * @param  array<string, string>  $words
     */
    public function __construct(public string $kind, public string $projectUlid, public array $words) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('aftercare.mail.'.$this->kind.'.subject', $this->words));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.aftercare-notice', with: ['url' => route('filament.portal.project', $this->projectUlid).'#aftercare']);
    }
}
