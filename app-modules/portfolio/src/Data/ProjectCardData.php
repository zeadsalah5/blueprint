<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Data;

use Finishing\Catalog\Data\Site\Placeholder;
use Finishing\Core\Data\ImageData;
use Finishing\Portfolio\Models\ShowcaseProject;
use Spatie\LaravelData\Data;

/**
 * One project as the grid and the homepage band draw it.
 *
 * Flat strings, already in one language: a card template that reaches back
 * into a model would run a query per card, and the projects grid draws
 * twelve at a time.
 */
class ProjectCardData extends Data
{
    public function __construct(
        public string $title,
        public string $url,
        public string $categoryName,
        public string $areaName,
        public string $typeName,
        public ?string $levelName,
        public ?int $areaSqm,
        public ImageData $image,
        /** The design's placeholder frame, used only when there is no photo. */
        public string $placeholder,
    ) {}

    /**
     * Not `from()`: spatie/laravel-data reserves that as a variadic factory
     * on every Data class, and overriding it with a typed signature is a
     * fatal error (same reason ImageData has `missing()`, ADR 34).
     */
    public static function forProject(ShowcaseProject $project, string $locale): self
    {
        return new self(
            title: (string) $project->getTranslation('title', $locale),
            url: lroute('projects.show', $project->slug, $locale),
            categoryName: (string) $project->service?->getTranslation('name', $locale),
            areaName: (string) $project->area?->getTranslation('name', $locale),
            typeName: $project->property_type->publicLabel($locale),
            levelName: $project->finishingLevel === null
                ? null
                : (string) $project->finishingLevel->getTranslation('name', $locale),
            areaSqm: $project->area_sqm,
            image: ImageData::forMedia(
                $project,
                ShowcaseProject::MEDIA_COVER,
                (string) $project->getTranslation('title', $locale),
                $locale,
            ),
            placeholder: Placeholder::forSlug($project->slug),
        );
    }
}
