<?php

declare(strict_types=1);

namespace Finishing\Crm\Listeners;

use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Events\LeadReceived;
use Finishing\Crm\Models\Lead;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\NotificationFeature;
use Throwable;

/** Tells the person who asked that we have it. NotifyStaffOfLead rings the staff's bell. */
final class AnswerNewLead
{
    public function __construct(private readonly CustomerMessages $messages) {}

    public function handle(LeadReceived $event): void
    {
        // Staff who typed it in know already, and the person is on the phone with them.
        $lead = $event->selfService ? Lead::query()->find($event->leadId) : null;

        if ($lead === null) {
            return;
        }

        // The lead is saved. Nothing here may show the visitor an error page.
        try {
            // The calculator sends its own email, with the estimate in it.
            if ($lead->source !== LeadSource::Calculator && NotificationFeature::CustomerMessages->isOn()) {
                $this->messages->send(new OutgoingMessage(MessageKind::LeadReceived, $lead->email, [
                    'name' => $lead->name, 'reference' => $lead->reference,
                ], customerId: $lead->customer_id, locale: $lead->locale ?? 'ar'));
            }
        } catch (Throwable $why) {
            report($why);
        }
    }
}
