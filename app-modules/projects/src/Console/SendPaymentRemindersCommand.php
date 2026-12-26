<?php

declare(strict_types=1);

namespace Finishing\Projects\Console;

use Finishing\Projects\Actions\SendPaymentReminders;
use Illuminate\Console\Command;

final class SendPaymentRemindersCommand extends Command
{
    protected $signature = 'projects:send-payment-reminders';

    protected $description = 'Remind customers of payments that are due or late';

    public function handle(SendPaymentReminders $reminders): int
    {
        $this->info("Reminded {$reminders->handle()}.");

        return self::SUCCESS;
    }
}
