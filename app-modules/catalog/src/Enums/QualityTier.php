<?php

declare(strict_types=1);

namespace Finishing\Catalog\Enums;

/**
 * The quality band of a material.
 *
 * These are the same four words as the finishing levels, on purpose: a
 * "premium" finishing level is built mostly from "premium" materials, which is
 * what lets the calculator swap a whole specification in one step in phase 07.
 *
 * The finishing levels themselves are rows in `finishing_levels`, not this
 * enum, because an editor needs to write their descriptions and included items.
 */
enum QualityTier: string
{
    case Economy = 'economy';
    case Standard = 'standard';
    case Premium = 'premium';
    case SuperLux = 'super_lux';

    public function label(): string
    {
        return match ($this) {
            self::Economy => 'اقتصادي',
            self::Standard => 'متوسط',
            self::Premium => 'مميز',
            self::SuperLux => 'سوبر لوكس',
        };
    }

    /**
     * The tier as a visitor reads it. `label()` is the admin's Arabic wording;
     * the material comparison table on the public site needs both languages.
     */
    public function publicLabel(?string $locale = null): string
    {
        return (string) __('qualityTier.'.$this->value, locale: $locale);
    }

    public function color(): string
    {
        return match ($this) {
            self::Economy => 'gray',
            self::Standard => 'info',
            self::Premium => 'primary',
            self::SuperLux => 'warning',
        };
    }

    /** Low to high, for sorting and for the level comparison table. */
    public function rank(): int
    {
        return match ($this) {
            self::Economy => 1,
            self::Standard => 2,
            self::Premium => 3,
            self::SuperLux => 4,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
