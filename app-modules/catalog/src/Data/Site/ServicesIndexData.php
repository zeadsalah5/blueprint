<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * The services index: every published category that has at least one
 * published service, plus the featured ones the page opens with.
 */
class ServicesIndexData extends Data
{
    /**
     * @param  list<ServiceGroupData>  $groups
     * @param  list<ServiceCardData>  $featured
     */
    public function __construct(
        public array $groups,
        public array $featured,
    ) {}

    /**
     * Every published service, flat — the header's mega menu and the quote
     * form's service select both need one list.
     *
     * @return list<ServiceCardData>
     */
    public function all(): array
    {
        $out = [];

        foreach ($this->groups as $group) {
            foreach ($group->services as $service) {
                $out[] = $service;
            }
        }

        return $out;
    }
}
