<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Carbon\CarbonInterface;

final readonly class PhasePlan
{
    /**
     * @param  list<array{title: string, is_done: bool}>  $tasks
     */
    public function __construct(
        public string $name,
        public ?CarbonInterface $start,
        public ?CarbonInterface $end,
        public array $tasks,
    ) {}
}
