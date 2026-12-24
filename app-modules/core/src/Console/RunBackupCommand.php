<?php

declare(strict_types=1);

namespace Finishing\Core\Console;

use Finishing\Core\Actions\RunBackup;
use Illuminate\Console\Command;

final class RunBackupCommand extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Back up the database and any new uploaded files, encrypted';

    public function handle(RunBackup $backup): int
    {
        $done = $backup->handle();
        $this->info("Stored {$done['name']}: {$done['tables']} tables, {$done['files']} new files, {$done['pruned']} old copies removed.");

        return self::SUCCESS;
    }
}
