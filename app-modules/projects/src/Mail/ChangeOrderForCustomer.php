<?php

declare(strict_types=1);

namespace Finishing\Projects\Mail;

use Finishing\Projects\Models\ChangeOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the customer there is extra work to decide on. The price is behind the sign-in, not in the email. */
class ChangeOrderForCustomer extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public ChangeOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('portal.mail.orderSubject', ['reference' => $this->order->reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.change-order', with: ['url' => route('filament.portal.project', $this->order->project->ulid)]);
    }
}
