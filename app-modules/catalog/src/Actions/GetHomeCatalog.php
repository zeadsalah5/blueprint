<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\Site\HomePageData;
use Finishing\Catalog\Data\Site\LevelCardData;
use Finishing\Catalog\Data\Site\ServiceCardData;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * The catalogue half of the homepage: the services the grid shows, the
 * finishing levels, the coverage, and the flat area list the quote form needs.
 *
 * Featured services come first, then the rest in `sort` order, because the
 * design's grid gives its first slot the most room. The list is capped at the
 * nine slots the composition has; everything beyond that is reached through
 * "كل الخدمات", which is what the link is for.
 */
final class GetHomeCatalog implements Action
{
    /** The homepage grid's fixed slot count (docs/design/pages-desktop-ar/Home.html). */
    public const int GRID_SLOTS = 9;

    public function __construct(
        private readonly GetActiveRegions $regions,
    ) {}

    public function handle(string $locale): HomePageData
    {
        return new HomePageData(
            services: $this->gridServices($locale),
            levels: $this->levels($locale),
            regions: $this->regions->handle($locale),
        );
    }

    /**
     * @return list<ServiceCardData>
     */
    private function gridServices(string $locale): array
    {
        /** @var Collection<int, Service> $services */
        $services = Service::query()
            ->published()
            ->with(['category', 'media'])
            ->orderByDesc('is_featured')
            ->orderBy('sort')
            ->orderBy('id')
            ->limit(self::GRID_SLOTS)
            ->get();

        $out = [];

        foreach ($services as $service) {
            $out[] = ServiceCardData::forService($service, $locale);
        }

        return $out;
    }

    /**
     * @return list<LevelCardData>
     */
    private function levels(string $locale): array
    {
        /** @var Collection<int, FinishingLevel> $levels */
        $levels = FinishingLevel::query()
            ->active()
            ->orderBy('sort')
            ->get();

        $out = [];

        foreach ($levels as $level) {
            $out[] = LevelCardData::forLevel($level, $locale);
        }

        return $out;
    }
}
