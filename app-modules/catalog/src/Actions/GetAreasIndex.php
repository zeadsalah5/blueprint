<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\Site\AreasIndexData;
use Finishing\Catalog\Data\Site\RegionData;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The areas index: the active regions, the service-group availability matrix,
 * and a flat index for the search box.
 *
 * The matrix is one query, not one per cell. With five groups and three
 * regions a naive implementation would be fifteen round trips for a table
 * nobody scrolls to.
 */
final class GetAreasIndex implements Action
{
    public function __construct(
        private readonly GetActiveRegions $regions,
    ) {}

    public function handle(string $locale): AreasIndexData
    {
        $regions = $this->regions->handle($locale);

        return new AreasIndexData(
            regions: $regions,
            matrix: $this->matrix($regions, $locale),
            index: $this->index($regions),
        );
    }

    /**
     * Which service groups are advertised in which region.
     *
     * @param  list<RegionData>  $regions
     * @return list<array{group: string, cells: list<bool>}>
     */
    private function matrix(array $regions, string $locale): array
    {
        if ($regions === []) {
            return [];
        }

        /** @var Collection<int, ServiceCategory> $categories */
        $categories = ServiceCategory::query()
            ->published()
            ->orderBy('sort')
            ->get();

        if ($categories->isEmpty()) {
            return [];
        }

        $available = $this->availability();

        $out = [];

        foreach ($categories as $category) {
            $cells = [];

            foreach ($regions as $region) {
                $slugs = array_map(static fn ($area): string => $area->slug, $region->areas);
                $hit = false;

                foreach ($slugs as $slug) {
                    if (in_array($category->id, $available[$slug] ?? [], true)) {
                        $hit = true;
                        break;
                    }
                }

                $cells[] = $hit;
            }

            $out[] = [
                'group' => (string) $category->getTranslation('name', $locale),
                'cells' => $cells,
            ];
        }

        return $out;
    }

    /**
     * area slug => the service category ids switched on there.
     *
     * @return array<string, list<int>>
     */
    private function availability(): array
    {
        /** @var list<object{slug: string, service_category_id: int}> $rows */
        $rows = DB::table('area_service')
            ->join('areas', 'areas.id', '=', 'area_service.area_id')
            ->join('services', 'services.id', '=', 'area_service.service_id')
            ->where('area_service.is_active', true)
            ->where('areas.is_active', true)
            ->where('services.status', PublishStatus::Published->value)
            ->whereNull('areas.deleted_at')
            ->whereNull('services.deleted_at')
            ->distinct()
            ->select('areas.slug', 'services.service_category_id')
            ->get()
            ->all();

        $out = [];

        foreach ($rows as $row) {
            $out[(string) $row->slug][] = (int) $row->service_category_id;
        }

        return $out;
    }

    /**
     * Every active area as a searchable row. Small enough to ship with the
     * page: twenty-two names beat a round trip per keystroke, and the search
     * then works with no JavaScript framework and no endpoint.
     *
     * @param  list<RegionData>  $regions
     * @return list<array{slug: string, name: string, region: string}>
     */
    private function index(array $regions): array
    {
        $out = [];

        foreach ($regions as $region) {
            foreach ($region->areas as $area) {
                $out[] = [
                    'slug' => $area->slug,
                    'name' => $area->name,
                    'region' => $region->name,
                ];
            }
        }

        return $out;
    }
}
