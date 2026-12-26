<?php

declare(strict_types=1);

namespace Finishing\Notifications\Console;

use Finishing\Notifications\Actions\PruneNotifications;
use Illuminate\Console\Command;

final class PruneNotificationsCommand extends Command
{
    protected $signature = 'notifications:prune';

    protected $description = 'Delete messages and notifications older than six months';

    public function handle(PruneNotifications $prune): int
    {
        $this->info("Deleted {$prune->handle()}.");

        return self::SUCCESS;
    }
}
