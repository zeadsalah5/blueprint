<?php

declare(strict_types=1);

namespace Finishing\Crm\Data;

use Finishing\Core\Contracts\FileScanResult;
use Spatie\LaravelData\Data;

/** A checked file waiting for its lead. The bytes are on the private disk. */
class LeadFileDraft extends Data
{
    public function __construct(
        /** Ours, never the visitor's: it is the name on disk. */
        public string $id,
        /** What the visitor called it. For display only. */
        public string $name,
        public string $extension,
        public int $size,
        public FileScanResult $scan,
    ) {}
}
