<?php

declare(strict_types=1);

namespace Finishing\Sales\Mail;

use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\SignatureCode;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Never queued: see SendSignatureCode. */
class SignatureCodeMail extends Mailable
{
    public function __construct(public Contract $contract, public string $code) {}

    public function envelope(): Envelope
    {
        // The code is not in the subject, which shows on a locked phone.
        return new Envelope(subject: (string) __('contract.mail.codeSubject', ['reference' => $this->contract->reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.signature-code', with: ['minutes' => SignatureCode::MINUTES]);
    }
}
