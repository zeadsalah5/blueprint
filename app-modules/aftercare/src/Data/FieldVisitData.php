<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Data;

use Spatie\LaravelData\Data;

/** One visit, as a supervisor's phone keeps it. */
class FieldVisitData extends Data
{
    /**
     * @param  list<string>  $photos
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $phone,
        public ?string $place,
        public string $category,
        public string $description,
        public ?string $instructions,
        public bool $urgent,
        public string $startsAt,
        public string $endsAt,
        public array $photos,
    ) {}
}
