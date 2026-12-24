<?php

declare(strict_types=1);

namespace Finishing\Core\Console;

use Finishing\Core\Actions\RestoreBackup;
use Finishing\Core\Actions\RunBackup;
use Finishing\Core\Contracts\BackupStore;
use Illuminate\Console\Command;

/**
 * Restores a backup, into a spare database unless told otherwise.
 *
 * Restoring over the live one drops every table in it, so that needs its name
 * typed out as well as the option.
 */
final class RestoreBackupCommand extends Command
{
    protected $signature = 'backup:restore
        {name=latest : A name from backup:list}
        {--into= : The database to restore into}
        {--files= : Restore missing uploaded files into this folder instead}
        {--over-live= : Type the live database name to allow replacing it}';

    protected $description = 'Restore a backup into a database, or the uploaded files into a folder';

    public function handle(RestoreBackup $restore, BackupStore $store): int
    {
        if ($this->option('files')) {
            $this->info($restore->files(rtrim((string) $this->option('files'), '/\\')).' files restored.');

            return self::SUCCESS;
        }

        $live = (string) config('database.connections.'.config('database.default').'.database');
        $into = (string) $this->option('into');

        if ($into === '') {
            $this->error('Say which database with --into=');

            return self::FAILURE;
        }

        if ($into === $live && $this->option('over-live') !== $live) {
            $this->error("[{$into}] is the live database. To replace it, add --over-live={$live}");

            return self::FAILURE;
        }

        $names = $store->names(RunBackup::DATABASE);
        $name = $this->argument('name') === 'latest' ? end($names) : (string) $this->argument('name');

        if ($name === false || ! $store->has($name)) {
            $this->error('There is no such backup.');

            return self::FAILURE;
        }

        /** @var array<string, mixed> $config */
        $config = config('database.connections.'.config('database.default'));
        config(['database.connections.restore' => ['database' => $into] + $config]);

        $count = $restore->handle($name, 'restore');
        $this->info("Restored {$name} into [{$into}]: {$count} statements.");

        return self::SUCCESS;
    }
}
