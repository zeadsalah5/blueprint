<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Data;

use Finishing\Aftercare\Enums\Urgency;

final readonly class MaintenanceInput
{
    /**
     * @param  string  $entryKey  Made by the form: the same one twice is one request.
     * @param  string|null  $item  The warranty item's ulid. Null for something that is not on the certificate.
     * @param  list<string>  $pictures  Paths.
     */
    public function __construct(
        public string $entryKey,
        public int $projectId,
        public ?string $item,
        public string $description,
        public Urgency $urgency,
        public array $pictures = [],
    ) {}
}
