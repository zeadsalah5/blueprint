<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\Site\ChecklistLineData;
use Finishing\Catalog\Data\Site\FactData;
use Finishing\Catalog\Data\Site\LevelCardData;
use Finishing\Catalog\Data\Site\MaterialRowData;
use Finishing\Catalog\Data\Site\RegionData;
use Finishing\Catalog\Data\Site\ServiceCardData;
use Finishing\Catalog\Data\Site\ServicePageData;
use Finishing\Catalog\Data\Site\StageData;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\AreaService;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Material;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Data\ImageData;
use Finishing\Core\Support\Icons;
use Finishing\Core\Support\LocalisedList;
use Illuminate\Database\Eloquent\Collection;

/**
 * Assembles one service page out of the service's Builder blocks, its
 * features, its areas and the materials it is quoted with.
 *
 * The blocks are a single JSON document the editor composes, so the shape is
 * read defensively: a block the editor never added is simply absent, and the
 * section that would have rendered it is absent too. Nothing here invents a
 * heading, a duration or a price to fill a gap.
 *
 * Block items carry nested `title.ar` / `title.en` maps, because they come
 * from Filament's dot-notation fields (ADR 28) — unlike the settings lists,
 * which are flat. `LocalisedList::translated()` reads both shapes' leaves.
 */
final class GetServicePage implements Action
{
    public function __construct(
        private readonly GetActiveRegions $regions,
    ) {}

    public function handle(Service $service, string $locale): ServicePageData
    {
        $service->loadMissing(['category', 'features']);

        $blocks = $this->blocks($service);
        $overview = $this->firstBlock($blocks, 'overview');
        $stages = $this->stages($blocks, $locale);
        $levels = $this->levels($blocks, $locale);
        $materialRows = $this->materialRows($blocks, $locale);

        $heading = is_array($overview['heading'] ?? null)
            ? LocalisedList::translated($overview['heading'], $locale)
            : null;

        $page = new ServicePageData(
            service: ServiceCardData::forService($service, $locale),
            overviewHeading: $heading,
            overviewParagraphs: $this->paragraphs($overview, $locale),
            checklist: $this->checklist($service, $blocks, $locale),
            features: $this->features($service, $locale),
            stages: $stages,
            materialTiers: $materialRows === [] ? [] : $this->tierLabels($locale),
            materialRows: $materialRows,
            levels: $levels,
            faqs: $service->faqList($locale),
            regions: $this->serviceRegions($service, $locale),
            related: [],
            facts: $this->facts($service, $stages, $levels, $locale),
            detail: ImageData::forMedia($service, Service::MEDIA_DETAIL, (string) $service->getTranslation('name', $locale), $locale),
            stagesImage: ImageData::forMedia($service, Service::MEDIA_STAGES, (string) $service->getTranslation('name', $locale), $locale),
            showsAuditor: ($this->firstBlock($blocks, 'checklist')['show_auditor'] ?? false) === true,
        );

        // A page with nothing of its own should not be a list of other pages.
        if ($page->hasContent()) {
            $page->related = $this->related($service, $locale);
        }

        return $page;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function blocks(Service $service): array
    {
        $out = [];

        foreach ($service->body ?? [] as $block) {
            if (is_string($block['type'] ?? null)) {
                $out[] = $block;
            }
        }

        return $out;
    }

    /**
     * The first block of a type, already unwrapped to its `data`.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return array<string, mixed>
     */
    private function firstBlock(array $blocks, string $type): array
    {
        foreach ($blocks as $block) {
            if ($block['type'] === $type && is_array($block['data'] ?? null)) {
                return $block['data'];
            }
        }

        return [];
    }

    /**
     * The overview's rich text, split into paragraphs.
     *
     * The editor writes it in a rich editor, so it arrives as HTML. It is
     * split on block tags and stripped rather than echoed raw: the design
     * styles the paragraphs itself, and an editor should not be able to put
     * markup into a page that the stylesheet has no rule for.
     *
     * @param  array<string, mixed>  $overview
     * @return list<string>
     */
    private function paragraphs(array $overview, string $locale): array
    {
        $content = is_array($overview['content'] ?? null)
            ? LocalisedList::translated($overview['content'], $locale)
            : null;

        if ($content === null) {
            return [];
        }

        $split = preg_split('#</(?:p|div|li|h[1-6])>#i', $content);

        $out = [];

        foreach ($split === false ? [] : $split as $chunk) {
            $text = trim(html_entity_decode(strip_tags($chunk), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($text !== '') {
                $out[] = $text;
            }
        }

        return $out;
    }

    /**
     * A line links to a service only while that service is published, and never
     * to the page it is already on.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<ChecklistLineData>
     */
    private function checklist(Service $service, array $blocks, string $locale): array
    {
        $items = $this->items($this->firstBlock($blocks, 'checklist'));
        $ulids = array_values(array_filter(array_column($items, 'service_ulid'), 'is_string'));

        $slugs = $ulids === [] ? [] : Service::query()
            ->published()
            ->whereKeyNot($service->getKey())
            ->whereIn('ulid', $ulids)
            ->pluck('slug', 'ulid')
            ->all();

        $out = [];

        foreach ($items as $item) {
            $text = is_array($item['text'] ?? null)
                ? LocalisedList::translated($item['text'], $locale)
                : null;

            if ($text !== null) {
                $out[] = new ChecklistLineData($text, $slugs[$item['service_ulid'] ?? ''] ?? null);
            }
        }

        return $out;
    }

    /**
     * The "what's included" grid comes from the service's own features, not
     * from a block: they are real rows with an icon each, which is what the
     * design draws there.
     *
     * @return list<IconItemData>
     */
    private function features(Service $service, string $locale): array
    {
        $out = [];

        foreach ($service->features as $feature) {
            $title = trim((string) $feature->getTranslation('title', $locale));

            if ($title === '') {
                continue;
            }

            $description = trim((string) $feature->getTranslation('description', $locale));
            $icon = $feature->icon;

            $out[] = new IconItemData(
                icon: is_string($icon) && Icons::path($icon) !== null ? $icon : null,
                title: $title,
                text: $description === '' ? null : $description,
            );
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<StageData>
     */
    private function stages(array $blocks, string $locale): array
    {
        $out = [];
        $number = 0;

        foreach ($this->items($this->firstBlock($blocks, 'stages')) as $item) {
            $title = is_array($item['title'] ?? null)
                ? LocalisedList::translated($item['title'], $locale)
                : null;

            if ($title === null) {
                continue;
            }

            $duration = $item['duration_days'] ?? null;

            $out[] = new StageData(
                number: ++$number,
                title: $title,
                text: is_array($item['description'] ?? null) ? LocalisedList::translated($item['description'], $locale) : null,
                output: is_array($item['output'] ?? null) ? LocalisedList::translated($item['output'], $locale) : null,
                durationDays: is_numeric($duration) ? (int) $duration : null,
            );
        }

        return $out;
    }

    /**
     * The levels this service is offered at, in the order the admin sorted
     * them — not the order the editor ticked the checkboxes in.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<LevelCardData>
     */
    private function levels(array $blocks, string $locale): array
    {
        $keys = $this->firstBlock($blocks, 'levels')['level_keys'] ?? null;

        if (! is_array($keys) || $keys === []) {
            return [];
        }

        /** @var Collection<int, FinishingLevel> $levels */
        $levels = FinishingLevel::query()
            ->active()
            ->whereIn('key', array_values(array_filter($keys, 'is_string')))
            ->orderBy('sort')
            ->get();

        $out = [];

        foreach ($levels as $level) {
            $out[] = LevelCardData::forLevel($level, $locale);
        }

        return $out;
    }

    /**
     * The comparison table: material categories down, quality tiers across.
     *
     * Only the materials the editor picked for this service, so the table
     * describes this service rather than the whole warehouse. A category with
     * nothing in it at a tier leaves that cell empty.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<MaterialRowData>
     */
    private function materialRows(array $blocks, string $locale): array
    {
        $ulids = $this->firstBlock($blocks, 'materials')['material_ulids'] ?? null;

        if (! is_array($ulids) || $ulids === []) {
            return [];
        }

        /** @var Collection<int, Material> $materials */
        $materials = Material::query()
            ->published()
            ->with('category')
            ->whereIn('ulid', array_values(array_filter($ulids, 'is_string')))
            ->orderBy('sort')
            ->get();

        /** @var array<string, array<string, list<string>>> $grid */
        $grid = [];

        foreach ($materials as $material) {
            $category = $material->category;

            if ($category === null) {
                continue;
            }

            $categoryName = (string) $category->getTranslation('name', $locale);
            $grid[$categoryName][$material->quality_tier->value][] = (string) $material->getTranslation('name', $locale);
        }

        $out = [];

        foreach ($grid as $categoryName => $byTier) {
            $cells = [];

            foreach ($this->tiers() as $tier) {
                $names = $byTier[$tier->value] ?? [];
                $cells[] = $names === [] ? null : implode('، ', $names);
            }

            $out[] = new MaterialRowData($categoryName, $cells);
        }

        return $out;
    }

    /**
     * Where the service is offered: the active regions, each narrowed to the
     * areas this service is switched on in.
     *
     * @return list<RegionData>
     */
    private function serviceRegions(Service $service, string $locale): array
    {
        /** @var array<string, bool> $slugs area slug => has its own landing page */
        $slugs = [];

        foreach ($service->areas()->wherePivot('is_active', true)->get() as $area) {
            $pivot = $area->pivot;
            $slugs[$area->slug] = $pivot instanceof AreaService && $pivot->landing_page_id !== null;
        }

        if ($slugs === []) {
            return [];
        }

        $out = [];

        foreach ($this->regions->handle($locale) as $region) {
            $areas = [];

            foreach ($region->areas as $area) {
                if (! array_key_exists($area->slug, $slugs)) {
                    continue;
                }

                $card = clone $area;
                $card->hasLocalPage = $slugs[$area->slug];
                $areas[] = $card;
            }

            if ($areas !== []) {
                $out[] = new RegionData(
                    slug: $region->slug,
                    name: $region->name,
                    intro: $region->intro,
                    areas: $areas,
                );
            }
        }

        return $out;
    }

    /**
     * Other published services in the same category.
     *
     * @return list<ServiceCardData>
     */
    private function related(Service $service, string $locale): array
    {
        /** @var Collection<int, Service> $services */
        $services = Service::query()
            ->published()
            ->with(['category', 'media'])
            ->where('service_category_id', $service->service_category_id)
            ->whereKeyNot($service->getKey())
            ->orderBy('sort')
            ->limit(8)
            ->get();

        $out = [];

        foreach ($services as $related) {
            $out[] = ServiceCardData::forService($related, $locale);
        }

        return $out;
    }

    /**
     * The three figures under the title — each one only if it exists.
     *
     * @param  list<StageData>  $stages
     * @param  list<LevelCardData>  $levels
     * @return list<FactData>
     */
    private function facts(Service $service, array $stages, array $levels, string $locale): array
    {
        $out = [];

        $price = $service->starting_price;

        if ($price !== null) {
            $unit = $service->price_unit;

            $out[] = new FactData(
                label: (string) __('serviceDetail.factPrice', locale: $locale),
                value: $price->format().($unit === null ? '' : ' / '.$unit->publicAbbreviation($locale)),
            );
        }

        if ($stages !== []) {
            $out[] = new FactData(
                label: (string) __('serviceDetail.factStages', locale: $locale),
                value: (string) count($stages),
            );
        }

        if ($levels !== []) {
            $out[] = new FactData(
                label: (string) __('serviceDetail.factLevels', locale: $locale),
                value: (string) count($levels),
            );
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return list<array<string, mixed>>
     */
    private function items(array $block): array
    {
        $out = [];

        foreach ($block['items'] ?? [] as $item) {
            if (is_array($item)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    /**
     * @return list<QualityTier>
     */
    private function tiers(): array
    {
        $tiers = QualityTier::cases();
        usort($tiers, static fn (QualityTier $a, QualityTier $b): int => $a->rank() <=> $b->rank());

        return $tiers;
    }

    /**
     * @return list<string>
     */
    private function tierLabels(string $locale): array
    {
        $out = [(string) __('serviceDetail.mtCategory', locale: $locale)];

        foreach ($this->tiers() as $tier) {
            $out[] = $tier->publicLabel($locale);
        }

        return $out;
    }
}
