<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Mail;

use Finishing\Identity\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/** Suggests a periodic check. An offer, so it carries a way to stop them. */
class CheckReminder extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /** @param list<string> $checks */
    public function __construct(public string $projectUlid, public int $customerId, public array $checks) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('aftercare.mail.check.subject'));
    }

    public function content(): Content
    {
        $customer = Customer::query()->withTrashed()->findOrFail($this->customerId);

        return new Content(markdown: 'mail.check-reminder', with: [
            'url' => route('filament.portal.project', $this->projectUlid).'#aftercare',
            'stop' => URL::signedRoute('ar.stop-reminders', ['customer' => $customer->ulid]),
        ]);
    }
}
