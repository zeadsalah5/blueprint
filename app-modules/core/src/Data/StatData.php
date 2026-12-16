<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/**
 * A verified company statistic on its way to the page.
 *
 * Only ever built from `CompanySettings::publishedStats()`, so a stat the
 * owner has not entered cannot reach a template at all. The label is a
 * translation key, not data: the number is the company's, the wording is the
 * site's.
 */
class StatData extends Data
{
    public function __construct(
        public string $key,
        public int $value,
    ) {}

    public function labelKey(): string
    {
        return "stats.{$this->key}.label";
    }

    public function noteKey(): string
    {
        return "stats.{$this->key}.note";
    }
}
