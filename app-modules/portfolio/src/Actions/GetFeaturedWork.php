<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Actions;

use Finishing\Portfolio\Data\ProjectCardData;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Portfolio\Models\Testimonial;

/**
 * The work and the words the homepage and the service pages show.
 *
 * Both bands render nothing until there is something real to put in them —
 * the "empty optional sections are not rendered" rule, which here is also
 * the brand rule: three placeholder cards under a "مشاريعنا" heading would
 * be exactly the invented proof CLAUDE.md forbids.
 */
final class GetFeaturedWork
{
    /**
     * Projects for a band, newest first, featured ones first of all.
     *
     * @return list<ProjectCardData>
     */
    public function projects(string $locale, int $limit = 3): array
    {
        $rows = ShowcaseProject::query()
            ->published()
            ->with(['area', 'service', 'finishingLevel', 'media'])
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit($limit)
            ->get()
            ->map(static fn (ShowcaseProject $project): ProjectCardData => ProjectCardData::forProject($project, $locale))
            ->values();

        /** @var list<ProjectCardData> $cards */
        $cards = $rows->all();

        return $cards;
    }

    /**
     * The projects documented in one area, for its page and for the service x
     * area landing page that depends on them existing.
     *
     * @return list<ProjectCardData>
     */
    public function inArea(int $areaId, string $locale, ?int $serviceId = null, int $limit = 3): array
    {
        $query = ShowcaseProject::query()
            ->published()
            ->with(['area', 'service', 'finishingLevel', 'media'])
            // A district's work counts for its city, so an area page is not
            // empty just because the project was filed one level down.
            ->where(static function ($inner) use ($areaId): void {
                $inner->where('area_id', $areaId)
                    ->orWhereHas('area', static fn ($area) => $area->where('parent_id', $areaId));
            })
            ->latest('published_at')
            ->limit($limit);

        if ($serviceId !== null) {
            $query->where(static function ($inner) use ($serviceId): void {
                $inner->where('service_id', $serviceId)
                    ->orWhereHas('services', static fn ($service) => $service->whereKey($serviceId));
            });
        }

        $rows = $query->get()
            ->map(static fn (ShowcaseProject $project): ProjectCardData => ProjectCardData::forProject($project, $locale))
            ->values();

        /** @var list<ProjectCardData> $cards */
        $cards = $rows->all();

        return $cards;
    }

    /**
     * Projects of one service, wherever they were built.
     *
     * @return list<ProjectCardData>
     */
    public function ofService(int $serviceId, string $locale, int $limit = 3): array
    {
        $rows = ShowcaseProject::query()
            ->published()
            ->with(['area', 'service', 'finishingLevel', 'media'])
            ->where(static function ($inner) use ($serviceId): void {
                $inner->where('service_id', $serviceId)
                    ->orWhereHas('services', static fn ($service) => $service->whereKey($serviceId));
            })
            ->latest('published_at')
            ->limit($limit)
            ->get()
            ->map(static fn (ShowcaseProject $project): ProjectCardData => ProjectCardData::forProject($project, $locale))
            ->values();

        /** @var list<ProjectCardData> $cards */
        $cards = $rows->all();

        return $cards;
    }

    /**
     * Client quotes that may be shown: approved, consented, and attached to
     * real work (ADR 13). The scope is the only gate, so no caller can
     * forget one of the three.
     *
     * @return list<array{name: string, body: string, rating: int|null}>
     */
    public function testimonials(string $locale, int $limit = 3): array
    {
        $out = [];

        $quotes = Testimonial::query()
            ->publishable()
            ->orderBy('sort')
            ->latest('id')
            ->limit($limit)
            ->get();

        foreach ($quotes as $quote) {
            $body = trim((string) $quote->getTranslation('body', $locale, false));

            if ($body === '') {
                continue;
            }

            $out[] = [
                'name' => $quote->display_name,
                'body' => $body,
                'rating' => $quote->rating,
            ];
        }

        return $out;
    }
}
