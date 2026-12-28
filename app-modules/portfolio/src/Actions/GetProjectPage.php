<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Actions;

use Finishing\Catalog\Data\Site\Placeholder;
use Finishing\Core\Data\ImageData;
use Finishing\Portfolio\Data\ProjectCardData;
use Finishing\Portfolio\Data\ProjectPageData;
use Finishing\Portfolio\Enums\ProjectStage;
use Finishing\Portfolio\Models\ShowcaseImage;
use Finishing\Portfolio\Models\ShowcaseProject;

/**
 * Reads one case study into the shape the template draws.
 *
 * Every optional fact is dropped when it is missing rather than printed
 * empty: the info panel shows five rows for a project with five facts, not
 * seven with two blanks. The brand rule is the reason — a dash where a
 * duration should be reads as a company that did not track it.
 */
final class GetProjectPage
{
    public function handle(ShowcaseProject $project, string $locale): ProjectPageData
    {
        return new ProjectPageData(
            title: (string) $project->getTranslation('title', $locale),
            summary: $this->text($project, 'summary', $locale),
            categoryName: (string) $project->service?->getTranslation('name', $locale),
            categoryUrl: ! $project->service?->isPublished() ? '' : lroute('services.show', $project->service->slug, $locale),
            areaName: (string) $project->area?->getTranslation('name', $locale),
            typeName: $project->property_type->publicLabel($locale),
            facts: $this->facts($project, $locale),
            gallery: $this->gallery($project, $locale),
            challenges: $this->text($project, 'challenges', $locale),
            solutions: $this->text($project, 'solutions', $locale),
            testimonials: $this->testimonials($project, $locale),
            services: $this->services($project, $locale),
            related: $this->related($project, $locale),
            cover: ImageData::forMedia(
                $project,
                ShowcaseProject::MEDIA_COVER,
                (string) $project->getTranslation('title', $locale),
                $locale,
            ),
            placeholder: Placeholder::forSlug($project->slug),
        );
    }

    /**
     * The info panel. Each row is included only if the editor recorded it.
     *
     * @return list<array{key: string, label: string}>
     */
    private function facts(ShowcaseProject $project, string $locale): array
    {
        $rows = [
            ['key' => (string) __('project.factType', [], $locale), 'label' => $project->property_type->publicLabel($locale)],
            ['key' => (string) __('project.factArea', [], $locale), 'label' => $project->area_sqm === null ? null : __('project.sqm', ['n' => $project->area_sqm], $locale)],
            ['key' => (string) __('project.factLevel', [], $locale), 'label' => $project->finishingLevel?->getTranslation('name', $locale)],
            ['key' => (string) __('project.factDuration', [], $locale), 'label' => $project->duration_weeks === null ? null : __('project.weeks', ['n' => $project->duration_weeks], $locale)],
            ['key' => (string) __('project.factLocation', [], $locale), 'label' => $project->area?->getTranslation('name', $locale)],
            ['key' => (string) __('project.factYear', [], $locale), 'label' => $project->completed_year === null ? null : (string) $project->completed_year],
        ];

        $out = [];

        foreach ($rows as $row) {
            $label = $row['label'];

            if ($label === null || trim((string) $label) === '') {
                continue;
            }

            $out[] = ['key' => $row['key'], 'label' => (string) $label];
        }

        return $out;
    }

    /**
     * @return array<string, list<array{image: ImageData, caption: string|null}>>
     */
    private function gallery(ShowcaseProject $project, string $locale): array
    {
        $out = [];

        foreach (ProjectStage::cases() as $stage) {
            $photos = [];

            foreach ($project->imagesOfStage($stage) as $image) {
                $photos[] = [
                    'image' => ImageData::forMedia(
                        $image,
                        ShowcaseImage::MEDIA_PHOTO,
                        (string) $image->getTranslation('alt', $locale),
                    ),
                    'caption' => $this->text($image, 'caption', $locale),
                ];
            }

            $out[$stage->value] = $photos;
        }

        return $out;
    }

    /**
     * Only the quotes the model says may be published: approved, consented
     * and attached to this project (ADR 13).
     *
     * @return list<array{name: string, body: string, rating: int|null}>
     */
    private function testimonials(ShowcaseProject $project, string $locale): array
    {
        $out = [];

        foreach ($project->testimonials as $quote) {
            if (! $quote->isPublishable()) {
                continue;
            }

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

    /**
     * @return list<array{title: string, url: string}>
     */
    private function services(ShowcaseProject $project, string $locale): array
    {
        $out = [];
        $seen = [];

        foreach ($project->services as $service) {
            $seen[$service->id] = true;

            // An unpublished service has no page to link to.
            if (! $service->isPublished()) {
                continue;
            }

            $out[] = [
                'title' => (string) $service->getTranslation('name', $locale),
                'url' => lroute('services.show', $service->slug, $locale),
            ];
        }

        // The headline service belongs in the list even when the editor did
        // not also tick it in the "services carried out" box.
        if ($project->service?->isPublished() && ! isset($seen[$project->service->id])) {
            array_unshift($out, [
                'title' => (string) $project->service->getTranslation('name', $locale),
                'url' => lroute('services.show', $project->service->slug, $locale),
            ]);
        }

        return $out;
    }

    /**
     * The fallback chain the design kit specifies: projects of the same
     * service first, then the area's, then the newest. Three at most, and
     * never this project.
     *
     * @return list<ProjectCardData>
     */
    private function related(ShowcaseProject $project, string $locale): array
    {
        $found = collect();

        foreach ([
            static fn ($query) => $query->where('service_id', $project->service_id),
            static fn ($query) => $query->where('area_id', $project->area_id),
            static fn ($query) => $query,
        ] as $narrow) {
            if ($found->count() >= 3) {
                break;
            }

            $query = ShowcaseProject::query()
                ->published()
                ->whereKeyNot($project->getKey())
                ->whereKeyNot($found->pluck('id')->all())
                ->with(['area', 'service', 'finishingLevel', 'media'])
                ->latest('published_at')
                ->limit(3 - $found->count());

            $narrow($query);

            $found = $found->concat($query->get());
        }

        /** @var list<ProjectCardData> $cards */
        $cards = $found
            ->map(static fn (ShowcaseProject $one): ProjectCardData => ProjectCardData::forProject($one, $locale))
            ->values()
            ->all();

        return $cards;
    }

    /**
     * One translated field, or null.
     *
     * `getTranslation(..., useFallback: false)` answers null when the editor
     * left that language blank — which is the whole point of asking without a
     * fallback, so the caller can drop the section rather than print the
     * other language's text.
     */
    private function text(ShowcaseProject|ShowcaseImage $model, string $key, string $locale): ?string
    {
        $value = $model->getTranslation($key, $locale, false);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
