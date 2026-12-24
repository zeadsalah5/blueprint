<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Spatie\LaravelData\Data;

class FieldProjectData extends Data
{
    /**
     * @param  list<array{id: string, name: string, progress: int}>  $phases
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $place,
        public array $phases,
        /** ISO times of the latest of each. The phone decides whether that is today. */
        public ?string $checkedInAt,
        public ?string $reportedAt,
    ) {}
}
