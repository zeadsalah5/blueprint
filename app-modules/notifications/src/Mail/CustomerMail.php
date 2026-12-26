<?php

declare(strict_types=1);

namespace Finishing\Notifications\Mail;

use Finishing\Core\Support\MailReadiness;
use Finishing\Notifications\Actions\RecordDelivery;
use Finishing\Notifications\Models\MessageLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use Illuminate\Queue\SerializesModels;
use Throwable;

/** Every email to a customer. The words are already chosen: they are on the log row. */
class CustomerMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> Seconds. */
    public array $backoff = [60, 300];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public MessageLog $log) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->log->subject);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.customer-text', markdown: 'mail.customer', with: $this->log->payload);
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        ['paper' => $paper, 'paper_id' => $id] = $this->log->payload;

        return $paper === null || $id === null ? [] : [app($paper)->attachment($id)];
    }

    /** @param Factory|Mailer $mailer */
    public function send($mailer): ?SentMessage
    {
        $sent = parent::send($mailer);

        // With no real mailer Laravel writes the email to a file and calls it
        // sent. The customer got nothing, and the log must say so.
        app(RecordDelivery::class)->handle($this->log, app(MailReadiness::class)->isReady() ? null : RecordDelivery::NO_MAILER);

        return $sent;
    }

    public function failed(Throwable $why): void
    {
        app(RecordDelivery::class)->handle($this->log, class_basename($why).': '.$why->getMessage());
    }
}
