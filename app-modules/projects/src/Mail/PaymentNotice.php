<?php

declare(strict_types=1);

namespace Finishing\Projects\Mail;

use Finishing\Projects\Models\PaymentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the customer about a payment. How much, and where to send it, stay behind the sign-in: a forged copy of this email has less to imitate. */
class PaymentNotice extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /** @param 'requested'|'received'|'rejected'|'due'|'overdue' $kind */
    public function __construct(public PaymentRequest $request, public string $kind) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('portal.mail.pay.'.$this->kind.'.subject', ['reference' => $this->request->reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-notice', with: ['url' => route('filament.portal.project', $this->request->project->ulid).'#payments']);
    }
}
