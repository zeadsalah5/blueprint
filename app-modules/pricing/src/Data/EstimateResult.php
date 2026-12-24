<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Core\Support\Locales;
use Spatie\LaravelData\Data;

/** A finished estimate: always a range, and always the sum of its own lines. */
class EstimateResult extends Data
{
    public function __construct(
        /** @var array<int, EstimateLine> */
        public array $lines,
        public int $totalMin,
        public int $totalMax,
    ) {}

    /**
     * The lines added up under their service category.
     *
     * @return list<array{name: string, min: int, max: int}>
     */
    public function sections(string $locale): array
    {
        $out = [];

        foreach ($this->lines as $line) {
            $name = self::text($line->section, $locale);
            $out[$name] ??= ['name' => $name, 'min' => 0, 'max' => 0];
            $out[$name]['min'] += $line->totalMin;
            $out[$name]['max'] += $line->totalMax;
        }

        return array_values($out);
    }

    /**
     * @param  array<string, string>  $translations
     */
    public static function text(array $translations, string $locale): string
    {
        return $translations[$locale] ?? $translations[Locales::DEFAULT] ?? '';
    }
}
