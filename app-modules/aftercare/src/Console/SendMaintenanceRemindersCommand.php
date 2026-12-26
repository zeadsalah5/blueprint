<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Console;

use Finishing\Aftercare\Actions\SendMaintenanceReminders;
use Illuminate\Console\Command;

final class SendMaintenanceRemindersCommand extends Command
{
    protected $signature = 'aftercare:send-maintenance-reminders';

    protected $description = 'Suggest periodic checks to customers when they come round';

    public function handle(SendMaintenanceReminders $reminders): int
    {
        $this->info("Reminded {$reminders->handle()}.");

        return self::SUCCESS;
    }
}
