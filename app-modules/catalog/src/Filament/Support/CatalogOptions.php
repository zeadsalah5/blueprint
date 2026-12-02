<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Select options built from a translatable `name` column.
 *
 * A `name` cast to `array` comes back as the decoded JSON, so the usual
 * `->pluck('name', 'id')` hands Filament an array where it wants a string.
 * Everything that needs a dropdown of catalog rows goes through here instead
 * of repeating the flattening.
 */
final class CatalogOptions
{
    /**
     * @param  class-string<Model>  $model
     * @return array<int|string, string>
     */
    public static function labelled(string $model, string $keyColumn = 'id', string $locale = 'ar'): array
    {
        /** @var array<int|string, mixed> $rows */
        $rows = $model::query()
            ->orderBy('sort')
            ->pluck('name', $keyColumn)
            ->all();

        return self::flatten($rows, $locale);
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array<int|string, string>
     */
    public static function flatten(array $rows, string $locale = 'ar'): array
    {
        $out = [];

        foreach ($rows as $key => $name) {
            $out[$key] = self::label($name, $locale, (string) $key);
        }

        return $out;
    }

    /**
     * Falls back to the other locale, then to the key itself: a row with no
     * Arabic name is a data problem the editor should see, not a blank option.
     */
    private static function label(mixed $name, string $locale, string $fallback): string
    {
        if (is_array($name)) {
            foreach ([$locale, 'ar', 'en'] as $candidate) {
                $value = $name[$candidate] ?? null;

                if (is_string($value) && $value !== '') {
                    return $value;
                }
            }

            return $fallback;
        }

        return is_string($name) && $name !== '' ? $name : $fallback;
    }
}
