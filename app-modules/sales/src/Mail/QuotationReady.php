<?php

declare(strict_types=1);

namespace Finishing\Sales\Mail;

use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Support\QuotationLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The link, and not the PDF: the page is where materials are chosen and the offer answered. */
class QuotationReady extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public QuotationVersion $version) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('quotation.mail.subject', ['reference' => $this->version->quotation->reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.quotation-ready', with: [
            'quotation' => $this->version->quotation,
            'url' => QuotationLink::for($this->version->quotation),
        ]);
    }
}
