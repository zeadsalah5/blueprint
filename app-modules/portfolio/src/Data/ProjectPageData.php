<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Data;

use Finishing\Core\Data\ImageData;
use Finishing\Portfolio\Enums\ProjectStage;

/**
 * One case study, ready to render.
 *
 * The gallery is grouped by stage here rather than in the template, because
 * the board's tabs are a fixed three and a stage with no photos is disabled
 * rather than hidden — "الصور قريبًا" in P3States, not a missing tab.
 */
final class ProjectPageData
{
    /**
     * @param  list<array{key: string, label: string}>  $facts
     * @param  array<string, list<array{image: ImageData, caption: string|null}>>  $gallery  stage value => photos
     * @param  list<array{name: string, body: string, rating: int|null}>  $testimonials
     * @param  list<array{title: string, url: string}>  $services
     * @param  list<ProjectCardData>  $related
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $summary,
        public readonly string $categoryName,
        public readonly string $categoryUrl,
        public readonly string $areaName,
        public readonly string $typeName,
        public readonly array $facts,
        public readonly array $gallery,
        public readonly ?string $challenges,
        public readonly ?string $solutions,
        public readonly array $testimonials,
        public readonly array $services,
        public readonly array $related,
        public readonly ImageData $cover,
        public readonly string $placeholder,
    ) {}

    /**
     * @return list<array{image: ImageData, caption: string|null}>
     */
    public function stage(ProjectStage $stage): array
    {
        return $this->gallery[$stage->value] ?? [];
    }

    public function hasStage(ProjectStage $stage): bool
    {
        return $this->stage($stage) !== [];
    }

    /**
     * Whether a before/after slider can be drawn at all: it needs one of
     * each, and showing it with only one side would be a broken promise.
     */
    public function hasBeforeAfter(): bool
    {
        return $this->hasStage(ProjectStage::Before) && $this->hasStage(ProjectStage::After);
    }

    /**
     * The photos as the JSON-LD wants them, skipping any that have no file
     * yet — an ImageObject with no URL is a structured-data error.
     *
     * @return list<array{url: string, caption: string|null}>
     */
    public function schemaImages(): array
    {
        $out = [];

        foreach ($this->gallery as $photos) {
            foreach ($photos as $photo) {
                if ($photo['image']->url === null) {
                    continue;
                }

                $out[] = ['url' => $photo['image']->url, 'caption' => $photo['caption']];
            }
        }

        return $out;
    }
}
