<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Enums\MessageTopic;
use Finishing\Notifications\Models\NotificationPreference;
use Illuminate\Support\Facades\DB;

/** Whether one topic reaches this customer by email. The portal's list has it either way. */
final class SetPreference implements Action
{
    public function handle(Customer $customer, MessageTopic $topic, bool $byEmail): void
    {
        DB::transaction(static function () use ($customer, $topic, $byEmail): void {
            if (NotificationPreference::allowsEmail($customer->id, $topic) === $byEmail) {
                return;
            }

            NotificationPreference::query()->updateOrCreate(['customer_id' => $customer->id, 'topic' => $topic], ['by_email' => $byEmail]);

            activity()->performedOn($customer)->causedBy($customer)->event('notifications.preference')
                ->withProperties(['topic' => $topic->value, 'by_email' => $byEmail])
                ->log($byEmail ? 'العميل رجّع إيميلات اختيارية' : 'العميل وقّف إيميلات اختيارية');
        });
    }
}
