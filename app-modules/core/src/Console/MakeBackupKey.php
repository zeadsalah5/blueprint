<?php

declare(strict_types=1);

namespace Finishing\Core\Console;

use Finishing\Core\Backup\BackupCipher;
use Illuminate\Console\Command;

final class MakeBackupKey extends Command
{
    protected $signature = 'backup:key';

    protected $description = 'Print a new backup key. It is not saved anywhere';

    public function handle(): int
    {
        $this->line('BACKUP_KEY='.BackupCipher::newKey());
        $this->warn('Put it in .env and keep a copy off this server. Backups made with one key open only with that key.');

        return self::SUCCESS;
    }
}
