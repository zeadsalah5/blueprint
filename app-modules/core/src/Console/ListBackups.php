<?php

declare(strict_types=1);

namespace Finishing\Core\Console;

use Finishing\Core\Actions\RunBackup;
use Finishing\Core\Contracts\BackupStore;
use Illuminate\Console\Command;

final class ListBackups extends Command
{
    protected $signature = 'backup:list';

    protected $description = 'List the stored database backups, oldest first';

    public function handle(BackupStore $store): int
    {
        foreach ($store->names(RunBackup::DATABASE) as $name) {
            $this->line($name);
        }

        $this->info(count($store->names(RunBackup::FILES)).' uploaded files stored.');

        return self::SUCCESS;
    }
}
