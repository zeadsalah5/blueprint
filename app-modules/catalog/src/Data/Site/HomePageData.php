<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * Everything the homepage renders from the catalogue.
 *
 * The editorial half of the page — hero, about, commitments, process, FAQ —
 * comes from `HomepageSettings`, and the figures from `CompanySettings`. The
 * homepage never queries anything itself: a template that could run a query
 * is a template that can hide an N+1.
 *
 * Featured projects and testimonials are absent on purpose. Their models
 * arrive in phase 05, so those two sections are simply not rendered, which is
 * the "empty optional sections are not rendered" rule rather than a gap.
 */
class HomePageData extends Data
{
    /**
     * @param  list<ServiceCardData>  $services  in `sort` order; the design's
     *                                           grid composition fills its nine slots from this list
     * @param  list<LevelCardData>  $levels
     * @param  list<RegionData>  $regions
     */
    public function __construct(
        public array $services,
        public array $levels,
        public array $regions,
    ) {}
}
