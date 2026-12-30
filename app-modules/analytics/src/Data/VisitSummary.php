<?php

declare(strict_types=1);

namespace Finishing\Analytics\Data;

use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Spatie\LaravelData\Data;

/** The figures above the visits table. "Week" is today and the six days before it, in Cairo. */
class VisitSummary extends Data
{
    /**
     * @param  list<int>  $daily  every visit, oldest day first
     * @param  array<string, int>  $people  the week's visits by people, by source
     * @param  array<string, list<int>>  $clicks  clicks a day, oldest first, by type
     * @param  array<string, int>  $adClicks  the week's clicks that came from an ad, by type
     */
    public function __construct(
        public array $daily,
        public int $botsToday,
        public int $addressesToday,
        public array $people,
        public int $aiCrawls,
        public array $clicks,
        public array $adClicks,
    ) {}

    public function today(): int
    {
        return $this->daily[count($this->daily) - 1];
    }

    public function peopleFrom(VisitSource $source): int
    {
        return $this->people[$source->value] ?? 0;
    }

    public function clicksToday(ContactType $type): int
    {
        return $this->clicks[$type->value][count($this->clicks[$type->value]) - 1];
    }

    public function clicksThisWeek(ContactType $type): int
    {
        return array_sum($this->clicks[$type->value]);
    }
}
