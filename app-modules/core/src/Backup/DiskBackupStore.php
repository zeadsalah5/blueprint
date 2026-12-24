<?php

declare(strict_types=1);

namespace Finishing\Core\Backup;

use Finishing\Core\Contracts\BackupStore;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Backups on any Laravel disk: a local folder, or an S3-compatible bucket. */
final class DiskBackupStore implements BackupStore
{
    public function put(string $name, string $localPath): void
    {
        $stream = fopen($localPath, 'rb');

        if ($stream === false || ! $this->disk()->writeStream($name, $stream)) {
            throw new RuntimeException("Could not store the backup [{$name}].");
        }

        if (is_resource($stream)) {
            fclose($stream);
        }
    }

    public function get(string $name, string $localPath): void
    {
        $from = $this->disk()->readStream($name);
        $to = fopen($localPath, 'wb');

        if ($from === null || $to === false || stream_copy_to_stream($from, $to) === false) {
            throw new RuntimeException("Could not read the backup [{$name}].");
        }

        fclose($from);
        fclose($to);
    }

    public function has(string $name): bool
    {
        return $this->disk()->exists($name);
    }

    public function names(string $prefix): array
    {
        $names = array_values($this->disk()->allFiles($prefix));
        sort($names);

        return $names;
    }

    public function delete(string $name): void
    {
        $this->disk()->delete($name);
    }

    private function disk(): Filesystem
    {
        return Storage::disk((string) config('backup.disk'));
    }
}
