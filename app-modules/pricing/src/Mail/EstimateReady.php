<?php

declare(strict_types=1);

namespace Finishing\Pricing\Mail;

use Finishing\Pricing\Actions\RenderEstimatePdf;
use Finishing\Pricing\Models\Estimate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The estimate, with its PDF. Queued: rendering takes seconds the visitor should not wait. */
class EstimateReady extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Estimate $estimate,
        public string $customerName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('calc.mail.subject', ['reference' => $this->estimate->lead_reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.estimate-ready');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $estimate = $this->estimate;

        return [
            Attachment::fromData(
                static fn (): string => app(RenderEstimatePdf::class)->handle($estimate),
                RenderEstimatePdf::fileName($estimate),
            )->withMime('application/pdf'),
        ];
    }
}
