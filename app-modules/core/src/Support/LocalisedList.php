<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Data\StepData;

/**
 * Reads an ordered list of translated items out of one JSON column.
 *
 * A list of translated items has nowhere good to live:
 * spatie/laravel-translatable would need a column per locale, and
 * spatie/laravel-settings casts only to primitive leaves. Both the settings
 * page and an area's own content therefore store one JSON document whose
 * items carry flat per-locale keys — `title_ar`, `title_en` — exactly as the
 * service page's Builder blocks do (ADR 28, ADR 36). This class is the single
 * reader for that shape, so the fallback rule and the "drop an item with no
 * title" rule exist once.
 *
 * A list, never a keyed map: MySQL 8 reorders JSON object keys while MariaDB
 * preserves them, so order has to come from the array index (ADR 35).
 */
final class LocalisedList
{
    /**
     * One translated field of one item, falling back to Arabic — the primary
     * language — and then to null so a template can drop the whole thing.
     *
     * @param  array<string, mixed>  $item
     */
    public static function value(array $item, string $key, string $locale): ?string
    {
        foreach ([$locale, Locales::DEFAULT] as $try) {
            $raw = $item["{$key}_{$try}"] ?? null;

            if (is_string($raw) && trim($raw) !== '') {
                return trim($raw);
            }
        }

        return null;
    }

    /**
     * A `locale => text` map, the shape single translated settings use.
     *
     * @param  array<string, mixed>  $field
     */
    public static function translated(array $field, string $locale): ?string
    {
        foreach ([$locale, Locales::DEFAULT] as $try) {
            $raw = $field[$try] ?? null;

            if (is_string($raw) && trim($raw) !== '') {
                return trim($raw);
            }
        }

        return null;
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return list<IconItemData>
     */
    public static function iconItems(array $rows, string $locale): array
    {
        $out = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $title = self::value($row, 'title', $locale);

            if ($title === null) {
                continue;
            }

            $icon = $row['icon'] ?? null;
            $icon = is_string($icon) && Icons::path($icon) !== null ? $icon : null;

            $out[] = new IconItemData(
                icon: $icon,
                title: $title,
                text: self::value($row, 'text', $locale),
            );
        }

        return $out;
    }

    /**
     * Positions come from the array index, never from the stored data: an
     * editor reordering steps must not be able to produce "01, 01, 03".
     *
     * @param  array<int|string, mixed>  $rows
     * @return list<StepData>
     */
    public static function steps(array $rows, string $locale): array
    {
        $out = [];
        $number = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $title = self::value($row, 'title', $locale);

            if ($title === null) {
                continue;
            }

            $out[] = new StepData(
                number: ++$number,
                title: $title,
                text: self::value($row, 'text', $locale),
            );
        }

        return $out;
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return list<FaqData>
     */
    public static function faqs(array $rows, string $locale): array
    {
        $out = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $question = self::value($row, 'question', $locale);
            $answer = self::value($row, 'answer', $locale);

            if ($question === null || $answer === null) {
                continue;
            }

            $out[] = new FaqData($question, $answer);
        }

        return $out;
    }
}
