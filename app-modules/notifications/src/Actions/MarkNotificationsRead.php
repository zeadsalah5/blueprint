<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Models\CustomerNotification;

final class MarkNotificationsRead implements Action
{
    /** @param int $upTo The newest one the customer was shown. Whatever came after it is still news. */
    public function handle(Customer $customer, int $upTo): void
    {
        CustomerNotification::query()->where('customer_id', $customer->id)->whereNull('read_at')->where('id', '<=', $upTo)->update(['read_at' => now()]);
    }
}
