<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Data;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * What the projects listing draws: the page of cards, the featured project
 * above them, and the options each filter offers.
 *
 * The filter options are built from the published projects themselves, not
 * from the whole catalogue: offering "فيلا" when no villa has been
 * documented leads every visitor who picks it to an empty page.
 */
final class ProjectsIndexData
{
    /**
     * @param  LengthAwarePaginator<int, ProjectCardData>  $projects
     * @param  array<string, array<string, string>>  $options  filter key => value => label
     */
    public function __construct(
        public readonly LengthAwarePaginator $projects,
        public readonly ?ProjectCardData $featured,
        public readonly array $options,
        public readonly int $total,
    ) {}

    public function isEmpty(): bool
    {
        return $this->projects->total() === 0;
    }

    /**
     * @return array<string, string>
     */
    public function optionsFor(string $key): array
    {
        return $this->options[$key] ?? [];
    }

    /**
     * The label a chip shows for an applied filter, or the raw value when
     * the filter names something that no longer exists.
     */
    public function labelFor(string $key, string $value): string
    {
        return $this->options[$key][$value] ?? $value;
    }
}
