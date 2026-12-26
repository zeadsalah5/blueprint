<?php

declare(strict_types=1);

namespace Finishing\Projects\Mail;

use Finishing\Projects\Filament\Pages\DuesPage;
use Finishing\Projects\Models\PaymentProof;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells finance there is a transfer to look for. Staff mail, so Arabic only. */
class ProofForFinance extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public PaymentProof $proof) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'صورة تحويل محتاجة مراجعة — '.$this->proof->request->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-proof', with: ['url' => DuesPage::getUrl(panel: 'admin')]);
    }
}
