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
     * Whether every Arabic text in the data also has its text in `$locale`.
     *
     * The readers above fall back to Arabic, so one missing line is Arabic on
     * a page that says it is English. Reads both shapes: nested `{ar, en}`
     * maps and flat `title_ar` keys. Data with no Arabic text passes.
     *
     * @param  array<int|string, mixed>  $data
     */
    public static function speaks(array $data, string $locale): bool
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if (! self::speaks($value, $locale)) {
                    return false;
                }

                continue;
            }

            $twin = match (true) {
                $key === Locales::DEFAULT => $locale,
                is_string($key) && str_ends_with($key, '_'.Locales::DEFAULT) => substr($key, 0, -strlen(Locales::DEFAULT)).$locale,
                default => null,
            };

            if ($twin !== null && self::hasText($value) && ! self::hasText($data[$twin] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /** An emptied rich editor leaves `<p></p>` behind, which says nothing. */
    private static function hasText(mixed $value): bool
    {
        return is_string($value) && trim(strip_tags($value)) !== '';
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
