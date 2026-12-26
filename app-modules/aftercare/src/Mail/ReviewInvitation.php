<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Asks for an honest Google review. No reward, and no word about how many stars. */
class ReviewInvitation extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public string $name, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('aftercare.mail.review.subject', ['brand' => __('brand')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.review-invitation');
    }
}
