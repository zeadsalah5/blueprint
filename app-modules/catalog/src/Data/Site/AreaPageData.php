<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\IconItemData;
use Spatie\LaravelData\Data;

/**
 * One area page.
 *
 * `services` lists what the company does here: the ones switched on for this
 * area first, then the rest flagged `onRequest`. A service with a published
 * service x area landing page is flagged too, so the pill links to the local
 * page rather than the generic one once phase 04 creates them.
 */
class AreaPageData extends Data
{
    /**
     * @param  string|null  $lead  the introduction's first sentence, under the place name
     * @param  list<string>  $introParagraphs  the rest of it, for its own section
     * @param  list<IconItemData>  $notes
     * @param  list<ServiceCardData>  $services
     * @param  list<FaqData>  $faqs  only those linked to this area, and that is intended: no shared set fills in for them
     * @param  list<AreaCardData>  $nearby
     * @param  list<FactData>  $glance
     * @param  list<array{slug: string, name: string}>  $ancestors  nearest last, for the breadcrumb
     */
    public function __construct(
        public AreaCardData $area,
        public ?string $regionName,
        public ?string $lead,
        public array $introParagraphs,
        public ?string $introHeading,
        public array $notes,
        public array $services,
        public array $faqs,
        public array $nearby,
        public array $glance,
        public array $ancestors,
    ) {}
}
