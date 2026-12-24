<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

use Finishing\Core\Backup\BackupCipher;
use Finishing\Core\Backup\DatabaseDump;
use Finishing\Core\Contracts\BackupStore;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Puts a backup back: the database onto a connection, or the files into a folder. */
final class RestoreBackup implements Action
{
    public function __construct(
        private readonly DatabaseDump $dump,
        private readonly BackupCipher $cipher,
        private readonly BackupStore $store,
    ) {}

    /** The number of statements run. */
    public function handle(string $name, string $connection): int
    {
        $work = storage_path('framework/cache/restore-'.Str::random(8));
        File::ensureDirectoryExists($work);

        try {
            $this->store->get($name, $work.'/sealed');
            // Opened whole before anything is dropped, so a damaged backup
            // is found out while the database is still there.
            $this->cipher->decrypt($work.'/sealed', $work.'/dump');

            return $this->dump->read($work.'/dump', $connection);
        } finally {
            File::deleteDirectory($work);
        }
    }

    /** Copies back the files that are missing from $root. The number copied. */
    public function files(string $root): int
    {
        $count = 0;

        foreach ($this->store->names(RunBackup::FILES) as $name) {
            $path = $root.'/'.substr($name, strlen(RunBackup::FILES) + 1, -strlen('.enc'));

            if (File::exists($path)) {
                continue;
            }

            File::ensureDirectoryExists(dirname($path));
            $sealed = $path.'.restoring';

            try {
                $this->store->get($name, $sealed);
                $this->cipher->decrypt($sealed, $path);
                $count++;
            } finally {
                File::delete($sealed);
            }
        }

        return $count;
    }
}
