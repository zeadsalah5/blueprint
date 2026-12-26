<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Data;

use Carbon\CarbonImmutable;

final readonly class VisitReport
{
    /**
     * @param  list<string>  $pictures  Paths. A phone sends its photos after the report instead.
     */
    public function __construct(
        public string $note,
        public bool $isSolved,
        public CarbonImmutable $completedAt,
        public ?string $clientId = null,
        public array $pictures = [],
    ) {}
}
