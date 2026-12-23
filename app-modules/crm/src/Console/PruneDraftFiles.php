<?php

declare(strict_types=1);

namespace Finishing\Crm\Console;

use Finishing\Crm\Support\DraftFiles;
use Illuminate\Console\Command;

/**
 * Deletes files from forms nobody sent.
 *
 * Someone who chose photos and left never agreed to us keeping them. A day is
 * far longer than the session that could still submit them.
 */
final class PruneDraftFiles extends Command
{
    protected $signature = 'crm:prune-draft-files';

    protected $description = 'Delete files uploaded to quote forms that were never sent';

    public function handle(): int
    {
        $disk = DraftFiles::disk();
        $cutoff = now()->subDay()->getTimestamp();

        $stale = array_filter(
            $disk->files(DraftFiles::DIRECTORY),
            static fn (string $path): bool => $disk->lastModified($path) < $cutoff,
        );

        $disk->delete(array_values($stale));
        $this->info('Deleted '.count($stale).' abandoned files.');

        return self::SUCCESS;
    }
}
