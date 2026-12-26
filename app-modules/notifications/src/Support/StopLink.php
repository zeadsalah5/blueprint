<?php

declare(strict_types=1);

namespace Finishing\Notifications\Support;

use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Enums\MessageTopic;
use Illuminate\Support\Facades\URL;

final class StopLink
{
    public static function for(Customer $customer, MessageTopic $topic): string
    {
        return URL::signedRoute('ar.stop-reminders', ['customer' => $customer->ulid, 'topic' => $topic->value]);
    }
}
