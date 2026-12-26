<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Models\ReminderOptOut;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Illuminate\Support\Facades\DB;

final class StopMaintenanceReminders implements Action
{
    public function handle(Customer $customer): void
    {
        DB::transaction(static function () use ($customer): void {
            if (ReminderOptOut::query()->createOrFirst(['customer_id' => $customer->id])->wasRecentlyCreated) {
                activity()->performedOn($customer)->causedBy($customer)->event('maintenance.reminders_stopped')->log('إيقاف تذكيرات الصيانة الدورية');
            }
        });
    }
}
