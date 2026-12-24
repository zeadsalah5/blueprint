<?php

declare(strict_types=1);

namespace Finishing\Core\Console;

use Illuminate\Console\Command;

/** The backup commands, for the provider to register. */
final class BackupCommands
{
    /**
     * @return list<class-string<Command>>
     */
    public static function all(): array
    {
        return [MakeBackupKey::class, RunBackupCommand::class, ListBackups::class, RestoreBackupCommand::class];
    }
}
