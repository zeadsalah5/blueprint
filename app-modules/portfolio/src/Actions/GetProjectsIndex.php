<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Actions;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Portfolio\Data\ProjectCardData;
use Finishing\Portfolio\Data\ProjectFilters;
use Finishing\Portfolio\Data\ProjectsIndexData;
use Finishing\Portfolio\Enums\PropertyType;
use Finishing\Portfolio\Models\ShowcaseProject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Reads the projects listing, filtered.
 *
 * Both the controller and the Livewire filter bar call this, so a filtered
 * page looks the same whether JavaScript ran or not — which is the whole
 * point of keeping the state in the query string.
 */
final class GetProjectsIndex
{
    private const int PER_PAGE = 12;

    public function handle(ProjectFilters $filters, string $locale): ProjectsIndexData
    {
        $query = ShowcaseProject::query()
            ->published()
            ->with(['area', 'service', 'finishingLevel', 'media'])
            ->latest('published_at');

        if ($filters->type !== null) {
            $query->where('property_type', $filters->type);
        }

        if ($filters->area !== null) {
            // By slug, so the URL reads `?loc=sheikh-zayed` rather than an id
            // that would change if the row were ever re-seeded. A child area
            // also matches its governorate, so "القاهرة" finds work in Maadi.
            $query->whereHas('area', static function ($area) use ($filters): void {
                $area->where('slug', $filters->area)
                    ->orWhereHas('parent', static fn ($parent) => $parent->where('slug', $filters->area));
            });
        }

        if ($filters->level !== null) {
            $query->whereHas('finishingLevel', static fn ($level) => $level->where('key', $filters->level));
        }

        if ($filters->service !== null) {
            $query->where(static function ($inner) use ($filters): void {
                $inner->whereHas('service', static fn ($service) => $service->where('slug', $filters->service))
                    ->orWhereHas('services', static fn ($service) => $service->where('slug', $filters->service));
            });
        }

        /** @var LengthAwarePaginator<int, ShowcaseProject> $page */
        $page = $query->paginate(self::PER_PAGE, ['*'], 'page', $filters->page)->withQueryString();

        return new ProjectsIndexData(
            projects: $page->through(static fn (ShowcaseProject $project): ProjectCardData => ProjectCardData::forProject($project, $locale)),
            featured: $this->featured($filters, $locale),
            options: $this->options($locale),
            total: $page->total(),
        );
    }

    /**
     * The project the board leads with. Only on the unfiltered page: a
     * featured villa above a list filtered to apartments reads as a bug.
     */
    private function featured(ProjectFilters $filters, string $locale): ?ProjectCardData
    {
        if ($filters->isFiltered()) {
            return null;
        }

        $project = ShowcaseProject::query()
            ->published()
            ->where('is_featured', true)
            ->with(['area', 'service', 'finishingLevel', 'media'])
            ->latest('published_at')
            ->first();

        return $project === null ? null : ProjectCardData::forProject($project, $locale);
    }

    /**
     * What each filter offers — derived from the published projects, so a
     * visitor can never pick a filter that returns nothing.
     *
     * @return array<string, array<string, string>>
     */
    private function options(string $locale): array
    {
        $used = ShowcaseProject::query()
            ->published()
            ->select(['property_type', 'area_id', 'finishing_level_id', 'service_id'])
            ->get();

        if ($used->isEmpty()) {
            return ['type' => [], 'loc' => [], 'level' => [], 'service' => []];
        }

        $types = [];
        foreach ($used->pluck('property_type')->unique() as $type) {
            if ($type instanceof PropertyType) {
                $types[$type->value] = $type->publicLabel($locale);
            }
        }

        // Areas are offered at the level a visitor thinks in: the city or
        // governorate, not every district the work happened to be in.
        $areas = [];
        $areaModels = Area::query()
            ->whereIn('id', $used->pluck('area_id')->unique()->filter())
            ->with('parent')
            ->get();

        foreach ($areaModels as $area) {
            $areas[$area->slug] = (string) $area->getTranslation('name', $locale);

            if ($area->parent !== null) {
                $areas[$area->parent->slug] = (string) $area->parent->getTranslation('name', $locale);
            }
        }

        $levels = [];
        foreach (FinishingLevel::query()->whereIn('id', $used->pluck('finishing_level_id')->unique()->filter())->get() as $level) {
            // `key` is a QualityTier cast, and the URL carries its value.
            $levels[$level->key->value] = (string) $level->getTranslation('name', $locale);
        }

        $services = [];
        foreach (Service::query()->whereIn('id', $used->pluck('service_id')->unique()->filter())->get() as $service) {
            $services[$service->slug] = (string) $service->getTranslation('name', $locale);
        }

        asort($areas);
        asort($services);

        return ['type' => $types, 'loc' => $areas, 'level' => $levels, 'service' => $services];
    }
}
