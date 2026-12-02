<?php

declare(strict_types=1);

namespace Finishing\Core\Filament\Support;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Arabic/English tabs for translatable fields, built by hand (ADR 28).
 *
 * `filament/spatie-laravel-translatable-plugin` has no Filament 5 release, so
 * rather than wait on upstream the fields are named with dot notation —
 * `name.ar`, `name.en` — which Filament writes into a nested array and
 * spatie/laravel-translatable's `array` cast stores as the JSON column. No
 * plugin, no custom state casting, and the form state is the same shape the
 * model expects.
 *
 * Arabic is the primary language (CLAUDE.md serves it at the root), so the
 * Arabic tab comes first and is the one whose fields are required.
 */
final class LocaleTabs
{
    /** Locale code => tab label, in display order. Arabic first. */
    public const array LOCALES = [
        'ar' => 'العربية',
        'en' => 'English',
    ];

    public const string PRIMARY = 'ar';

    /**
     * @param  callable(string): array<int, Component>  $fields  called once per locale
     */
    public static function make(callable $fields, string $key = 'translations'): Tabs
    {
        $tabs = [];

        foreach (self::LOCALES as $locale => $label) {
            $tabs[] = Tab::make($label)
                ->schema($fields($locale));
        }

        return Tabs::make($key)
            ->tabs($tabs)
            ->columnSpanFull();
    }

    /**
     * Whether a field in this locale must be filled. Only Arabic is required:
     * the site is Arabic first and an English translation may legitimately
     * arrive later, but a row with no Arabic name is unusable.
     */
    public static function isRequired(string $locale): bool
    {
        return $locale === self::PRIMARY;
    }
}
