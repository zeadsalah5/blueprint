<?php

declare(strict_types=1);

namespace Finishing\Crm\Notifications;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirms a booked site visit to the customer.
 *
 * Queued, because the cron-drained queue is what keeps a slow mail server from
 * holding up the coordinator's screen (CLAUDE.md: the queue is drained by
 * `queue:work --stop-when-empty` each minute, so this arrives within about a
 * minute rather than instantly — acceptable for a visit days away).
 */
final class VisitConfirmation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Lead $lead,
        private readonly EngineerSlot $slot,
    ) {}

    /**
     * @return list<string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail', 'whatsapp'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $when = $this->slot->starts_at->timezone('Africa/Cairo');

        return (new MailMessage)
            ->subject(__('crm.visit.confirm_subject', ['reference' => $this->lead->reference]))
            ->greeting(__('crm.visit.greeting', ['name' => $this->lead->name]))
            ->line(__('crm.visit.confirm_body', [
                'date' => $when->translatedFormat('l j F Y'),
                'time' => $when->translatedFormat('g:i a'),
            ]))
            ->line(__('crm.visit.reference', ['reference' => $this->lead->reference]));
    }

    /**
     * @return array{template: string, params: array<string, string>}
     */
    public function toWhatsApp(mixed $notifiable): array
    {
        $when = $this->slot->starts_at->timezone('Africa/Cairo');

        return [
            'template' => 'visit_confirmation',
            'params' => [
                'name' => $this->lead->name,
                'date' => $when->translatedFormat('j F Y'),
                'time' => $when->translatedFormat('g:i a'),
                'reference' => $this->lead->reference,
            ],
        ];
    }
}
