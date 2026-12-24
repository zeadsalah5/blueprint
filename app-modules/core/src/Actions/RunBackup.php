<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

use Finishing\Core\Backup\BackupCipher;
use Finishing\Core\Backup\DatabaseDump;
use Finishing\Core\Contracts\BackupStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Backs up the database, and any uploaded file not backed up before.
 *
 * Files are stored one by one and never again: medialibrary gives each its own
 * folder and does not change it. Zipping them all every night would grow
 * without end on a host that counts CPU seconds.
 */
final class RunBackup implements Action
{
    public const string DATABASE = 'database';

    public const string FILES = 'files';

    /** When the last one finished, for the health check. */
    public const string LAST_RUN = 'backup.last_run';

    public function __construct(
        private readonly DatabaseDump $dump,
        private readonly BackupCipher $cipher,
        private readonly BackupStore $store,
    ) {}

    /**
     * @return array{name: string, tables: int, files: int, pruned: int}
     */
    public function handle(): array
    {
        $work = storage_path('framework/cache/backup-'.Str::random(8));
        File::ensureDirectoryExists($work);

        try {
            $name = self::DATABASE.'/'.now()->format('Y-m-d_His').'.sql.gz.enc';
            $tables = $this->dump->write($work.'/dump');
            $this->cipher->encrypt($work.'/dump', $work.'/sealed');
            $this->store->put($name, $work.'/sealed');

            $files = $this->files($work);
        } finally {
            // The plain dump holds every customer's details.
            File::deleteDirectory($work);
        }

        $pruned = $this->prune();
        Cache::forever(self::LAST_RUN, now()->getTimestamp());

        return ['name' => $name, 'tables' => $tables, 'files' => $files, 'pruned' => $pruned];
    }

    private function files(string $work): int
    {
        $stored = array_flip($this->store->names(self::FILES));
        $root = storage_path('app');
        $count = 0;
        /** @var list<string> $folders */
        $folders = config('backup.folders');
        /** @var list<string> $skip */
        $skip = config('backup.skip');

        foreach ($folders as $folder) {
            if (! File::isDirectory($root.'/'.$folder)) {
                continue;
            }

            foreach (File::allFiles($root.'/'.$folder) as $file) {
                $path = $folder.'/'.str_replace('\\', '/', $file->getRelativePathname());
                $name = self::FILES.'/'.$path.'.enc';

                if (Str::startsWith($path, $skip) || isset($stored[$name])) {
                    continue;
                }

                $this->cipher->encrypt($file->getPathname(), $work.'/file');
                $this->store->put($name, $work.'/file');
                $count++;
            }
        }

        return $count;
    }

    /** Keeps the recent days, then the first copy of each month. */
    private function prune(): int
    {
        $daily = now()->subDays((int) config('backup.keep_days'))->format('Y-m-d');
        $monthly = now()->subMonths((int) config('backup.keep_months'))->format('Y-m');
        $months = [];
        $deleted = 0;

        foreach ($this->store->names(self::DATABASE) as $name) {
            $day = substr(basename($name), 0, 10);
            $month = substr($day, 0, 7);
            $isFirstOfMonth = ! isset($months[$month]);
            $months[$month] = true;

            if ($day >= $daily || ($isFirstOfMonth && $month >= $monthly)) {
                continue;
            }

            $this->store->delete($name);
            $deleted++;
        }

        return $deleted;
    }
}
