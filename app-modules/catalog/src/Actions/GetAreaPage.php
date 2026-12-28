<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\Site\AreaCardData;
use Finishing\Catalog\Data\Site\AreaPageData;
use Finishing\Catalog\Data\Site\FactData;
use Finishing\Catalog\Data\Site\ServiceCardData;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\AreaService;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * One area page: what the company does here, what is particular about the
 * place, and where else it works nearby.
 *
 * Services are ordered the way a visitor reads them: the ones switched on for
 * this area first, then everything else in the catalogue flagged "حسب الطلب".
 * Listing the rest is honest rather than padding — the company will quote them
 * here, it just has not published a local page for them.
 *
 * "Nearby" is the rest of the same governorate, not a distance calculation.
 * The areas carry coordinates, but a radius would need a vendor-specific
 * spatial function, which ADR 25 forbids, and a sibling list is what the
 * design actually shows.
 */
final class GetAreaPage implements Action
{
    public function handle(Area $area, string $locale): AreaPageData
    {
        $area->loadMissing(['parent']);

        $region = $this->region($area);
        $regionName = $region === null ? null : (string) $region->getTranslation('name', $locale);
        $services = $this->services($area, $locale);
        $activeCount = $this->countActive($services);

        return new AreaPageData(
            area: AreaCardData::forArea($area, $locale, $regionName, $activeCount),
            regionName: $regionName,
            introParagraphs: $this->paragraphs((string) $area->getTranslation('intro', $locale)),
            introHeading: trim((string) $area->getTranslation('intro_heading', $locale, false)) ?: null,
            notes: $area->localNotes($locale),
            services: $services,
            // On purpose: the questions linked to this area in the panel, and
            // nothing else. Linking one question shows that question alone; an
            // area with none shows no FAQ section and emits no FAQPage. There
            // is no shared set behind it, which would repeat on every area.
            faqs: $area->faqList($locale),
            nearby: $this->nearby($area, $region, $locale),
            glance: $this->glance($area, $regionName, $activeCount, $locale),
            ancestors: $this->ancestors($area, $locale),
        );
    }

    /** The governorate this area sits under — itself, if it is one. */
    private function region(Area $area): ?Area
    {
        $node = $area;

        while ($node->parent instanceof Area) {
            $node = $node->parent;
            $node->loadMissing('parent');
        }

        return $node->is($area) ? null : $node;
    }

    /**
     * @return list<ServiceCardData>
     */
    private function services(Area $area, string $locale): array
    {
        /** @var Collection<int, Service> $linked */
        $linked = $area->services()->published()->with('category')->orderBy('sort')->get();

        $on = [];
        $off = [];

        foreach ($linked as $service) {
            $pivot = $service->pivot;
            $isActive = $pivot instanceof AreaService && $pivot->is_active;
            $hasPage = $pivot instanceof AreaService && $pivot->landing_page_id !== null;

            $card = ServiceCardData::forService($service, $locale)->inArea($isActive, $hasPage);

            if ($isActive) {
                $on[] = $card;
            } else {
                $off[] = $card;
            }
        }

        return [...$on, ...$off];
    }

    /**
     * @param  list<ServiceCardData>  $services
     */
    private function countActive(array $services): int
    {
        $count = 0;

        foreach ($services as $service) {
            if (! $service->onRequest) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<AreaCardData>
     */
    private function nearby(Area $area, ?Area $region, string $locale): array
    {
        if ($region === null) {
            return [];
        }

        $regionName = (string) $region->getTranslation('name', $locale);
        $out = [];

        foreach ($region->descendants() as $node) {
            if (! $node->is_active || $node->is($area)) {
                continue;
            }

            $out[] = AreaCardData::forArea($node, $locale, $regionName);

            if (count($out) === 6) {
                break;
            }
        }

        return $out;
    }

    /**
     * The strip under the area name. Each fact is added only when it has a
     * value, so an area the editor has barely filled in shows two cells
     * rather than five empty ones.
     *
     * @return list<FactData>
     */
    private function glance(Area $area, ?string $regionName, int $activeCount, string $locale): array
    {
        $out = [];

        if ($regionName !== null) {
            $out[] = new FactData((string) __('areaDetail.glRegion', locale: $locale), $regionName);
        }

        $out[] = new FactData((string) __('areaDetail.glLevel', locale: $locale), $area->level->publicLabel($locale));

        if ($activeCount > 0) {
            $out[] = new FactData((string) __('areaDetail.glServices', locale: $locale), (string) $activeCount);
        }

        // The immediate parent, but only when it adds something: for a city
        // the parent *is* the region, and repeating it would waste a cell.
        $parent = $area->parent;

        if ($parent instanceof Area && $parent->is_active) {
            $parentName = (string) $parent->getTranslation('name', $locale);

            if ($parentName !== $regionName) {
                $out[] = new FactData((string) __('areaDetail.glParent', locale: $locale), $parentName);
            }
        }

        return $out;
    }

    /**
     * Ancestors furthest first, so the breadcrumb reads
     * الرئيسية › المناطق › القاهرة › القاهرة الجديدة › التجمع الخامس.
     *
     * @return list<array{slug: string, name: string}>
     */
    private function ancestors(Area $area, string $locale): array
    {
        $out = [];

        foreach ($area->ancestors()->reverse() as $node) {
            if (! $node->is_active) {
                continue;
            }

            $out[] = [
                'slug' => $node->slug,
                'name' => (string) $node->getTranslation('name', $locale),
            ];
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function paragraphs(string $text): array
    {
        $out = [];

        foreach (preg_split('/\R{2,}/', trim($text)) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk !== '') {
                $out[] = $chunk;
            }
        }

        return $out;
    }
}
