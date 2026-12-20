<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Enums;

/**
 * What kind of unit the work was done in — the projects board's first filter
 * and the case study's first fact.
 *
 * The five come from the design boards' own filter list. They are a fixed
 * enum rather than a lookup table because the public site filters on them
 * and a free-text column would make "شقة" and "شقه" two different filters.
 */
enum PropertyType: string
{
    case Apartment = 'apartment';
    case Villa = 'villa';
    case Duplex = 'duplex';
    case Office = 'office';
    case Retail = 'retail';

    public function label(): string
    {
        return match ($this) {
            self::Apartment => 'شقة',
            self::Villa => 'فيلا',
            self::Duplex => 'دوبلكس',
            self::Office => 'مكتب',
            self::Retail => 'محل تجاري',
        };
    }

    public function labelKey(): string
    {
        return 'project.type.'.$this->value;
    }

    /** The public label, in the visitor's language (ADR 40). */
    public function publicLabel(?string $locale = null): string
    {
        return (string) __($this->labelKey(), [], $locale);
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
