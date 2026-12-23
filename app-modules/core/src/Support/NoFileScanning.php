<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

use Finishing\Core\Contracts\FileScanner;
use Finishing\Core\Contracts\FileScanResult;

/**
 * The driver for a host that cannot scan: it reports that it did not check.
 *
 * Hostinger shared hosting disables `proc_open` (ADR 19), so there is no way
 * to hand a file to ClamAV or to any other scanner binary. Answering
 * `Unchecked` rather than `Clean` is the whole point — the same reasoning as
 * `NoLocalProjects` returning 0 instead of skipping its check. A null driver
 * that claims success teaches the rest of the system to trust something that
 * never happened.
 *
 * What keeps uploads tolerable in the meantime lives in the validation rules,
 * not here: the real MIME type read from the file's bytes, an extension
 * allow-list, a size cap, and re-encoding every image through GD so that
 * anything appended after the image data is discarded rather than stored.
 */
final class NoFileScanning implements FileScanner
{
    public function scan(string $path): FileScanResult
    {
        return FileScanResult::Unchecked;
    }

    public function isAvailable(): bool
    {
        return false;
    }
}
