<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Support\DateWords;

final class VisitMessage
{
    public static function about(MessageKind $kind, Lead $lead, EngineerSlot $slot): OutgoingMessage
    {
        $locale = $lead->locale ?? 'ar';

        return new OutgoingMessage($kind, $lead->email, [
            'name' => $lead->name,
            'date' => DateWords::of($slot->starts_at, $locale, 'l j F Y'),
            'time' => DateWords::of($slot->starts_at, $locale, 'g:i a'),
            'reference' => $lead->reference,
        ], customerId: $lead->customer_id, locale: $locale);
    }
}
