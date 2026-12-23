<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * Whether an uploaded file is safe to keep.
 *
 * A contract because the host decides the driver (ADR 24). Scanning a file
 * means handing it to a scanner process, and `proc_open` is disabled on
 * Hostinger shared hosting (ADR 19) — so ClamAV, or anything else that shells
 * out, cannot run there at all. Moving to a VPS later means adding a driver
 * and a config line, not rewriting the upload pipeline.
 *
 * The shipped driver is `NoFileScanning`, which answers "I did not check".
 * That is deliberately not the same as "clean": the upload pipeline must be
 * able to tell the difference, so it can refuse to treat an unchecked file as
 * verified. What protects the site in the meantime is validation the platform
 * *can* do without a subprocess — the real MIME type read from the file's own
 * bytes, an extension allow-list, a size cap, and re-encoding images through
 * GD so that anything hidden after the image data does not survive.
 *
 * None of that is a virus scanner, and this interface exists so nobody has to
 * pretend otherwise.
 */
interface FileScanner
{
    /**
     * Scan the file at an absolute path.
     *
     * Implementations must not throw for an infected file: an infection is an
     * answer, not an error. They may throw when the scanner itself is broken,
     * because silently passing a file the scanner could not read is the one
     * outcome worse than refusing it.
     */
    public function scan(string $path): FileScanResult;

    /**
     * Whether a real scanner is behind this. The admin says "uploads are not
     * virus-scanned on this host" rather than implying a check happened, and
     * the upload settings use it to warn whoever turns uploads on.
     */
    public function isAvailable(): bool;
}
