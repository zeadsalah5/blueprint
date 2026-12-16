<?php

declare(strict_types=1);

namespace Finishing\Catalog\Enums;

/**
 * Depth of a node in the areas tree.
 *
 * Stored as a column rather than computed, so a query can ask for "all
 * governorates" or "every district under Cairo" without walking the tree
 * (ADR 27 keeps the tree a plain parent_id, so this column is what keeps the
 * common lookups to one index read).
 */
enum AreaLevel: string
{
    case Governorate = 'governorate';
    case City = 'city';
    case District = 'district';

    public function label(): string
    {
        return match ($this) {
            self::Governorate => 'محافظة',
            self::City => 'مدينة',
            self::District => 'حي',
        };
    }

    /**
     * The label a visitor sees, in their language.
     *
     * `label()` above stays Arabic: it is the admin's wording, and the admin
     * is Arabic-only. The public site has two languages, so its wording has to
     * come from lang/*.json like every other string on a page.
     */
    public function publicLabel(?string $locale = null): string
    {
        return (string) __('areaLevel.'.$this->value, locale: $locale);
    }

    public function depth(): int
    {
        return match ($this) {
            self::Governorate => 0,
            self::City => 1,
            self::District => 2,
        };
    }

    /** The level a child of this node takes, or null at the deepest level. */
    public function childLevel(): ?self
    {
        return match ($this) {
            self::Governorate => self::City,
            self::City => self::District,
            self::District => null,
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
