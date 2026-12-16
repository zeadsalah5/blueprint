<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Finishing\Catalog\Models\FinishingLevel;
use Spatie\LaravelData\Data;

/**
 * One finishing level.
 *
 * No price: a level's rate is time-versioned commercial data that lives in the
 * pricing module from phase 07 (ADR 11), so this card can only ever show what
 * the level includes. `rank` drives the four bars the design draws.
 */
class LevelCardData extends Data
{
    /**
     * @param  list<string>  $included
     */
    public function __construct(
        public string $slug,
        public string $key,
        public string $name,
        public ?string $latinName,
        public ?string $summary,
        public array $included,
        public int $rank,
    ) {}

    public static function forLevel(FinishingLevel $level, string $locale): self
    {
        $included = $level->getTranslation('included', $locale);
        $latin = trim((string) $level->getTranslation('name', 'en'));
        $summary = trim((string) $level->getTranslation('summary', $locale));

        return new self(
            slug: $level->slug,
            key: $level->key->value,
            name: (string) $level->getTranslation('name', $locale),
            // Shown as a small Latin caption beside the Arabic name, as the
            // boards do; dropped when it is the same string.
            latinName: ($latin === '' || $latin === $level->getTranslation('name', $locale)) ? null : $latin,
            summary: $summary === '' ? null : $summary,
            included: is_array($included) ? array_values(array_filter(array_map(
                static fn (mixed $line): string => is_string($line) ? trim($line) : '',
                $included,
            ), static fn (string $line): bool => $line !== '')) : [],
            rank: $level->key->rank(),
        );
    }
}
