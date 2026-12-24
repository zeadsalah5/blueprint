<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\Site\AreaCardData;
use Finishing\Catalog\Data\Site\RegionData;
use Finishing\Catalog\Models\Area;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The coverage the public site may show: each active governorate with its
 * whole active subtree flattened beneath it.
 *
 * Flattened on purpose. The tree is three levels (ADR 27), but a visitor
 * looking for الشيخ زايد does not care whether it is a city or a district, and
 * the design prints one list of places per region with the level only as a
 * small label.
 *
 * `is_active` is the single gate (ADR 29). `PublishArea` activates a node's
 * ancestors, so an active district always has an active governorate above it
 * and this never drops a live area.
 *
 * The service counts come from one grouped query rather than a count per
 * area: twenty-two areas would otherwise be twenty-two queries on a page that
 * has to render in under 2.5 seconds on a phone.
 */
final class GetActiveRegions implements Action
{
    /**
     * @return list<RegionData>
     */
    public function handle(string $locale): array
    {
        $counts = $this->activeServiceCounts();

        /** @var Collection<int, Area> $roots */
        $roots = Area::query()
            ->active()
            ->roots()
            // One level past the last, so asking a district for its children
            // is answered by an empty relation and not by a query.
            ->with(['media', 'children.media', 'children.children.media', 'children.children.children'])
            ->orderBy('sort')
            ->get();

        $out = [];

        foreach ($roots as $root) {
            $regionName = (string) $root->getTranslation('name', $locale);
            $areas = [];

            foreach ($root->descendants() as $node) {
                if (! $node->is_active) {
                    continue;
                }

                $areas[] = AreaCardData::forArea(
                    area: $node,
                    locale: $locale,
                    regionName: $regionName,
                    servicesCount: $counts[$node->id] ?? 0,
                );
            }

            if ($areas === []) {
                continue;
            }

            $intro = trim((string) $root->getTranslation('intro', $locale));

            $out[] = new RegionData(
                slug: $root->slug,
                name: $regionName,
                intro: $intro === '' ? null : $intro,
                areas: $areas,
            );
        }

        return $out;
    }

    /**
     * area id => number of published services switched on there.
     *
     * @return array<int, int>
     */
    private function activeServiceCounts(): array
    {
        /** @var list<object{area_id: int, total: int}> $rows */
        $rows = DB::table('area_service')
            ->join('services', 'services.id', '=', 'area_service.service_id')
            ->where('area_service.is_active', true)
            ->where('services.status', PublishStatus::Published->value)
            ->whereNull('services.deleted_at')
            ->groupBy('area_service.area_id')
            ->select('area_service.area_id', DB::raw('count(*) as total'))
            ->get()
            ->all();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row->area_id] = (int) $row->total;
        }

        return $out;
    }
}
