<?php

declare(strict_types=1);

namespace Finishing\Catalog\Enums;

/**
 * What kind of unit the work is done in — the projects board's first filter,
 * the case study's first fact, and the quote wizard's first question.
 *
 * The first five come from the design boards' own filter list; `clinic` was
 * added for the cost calculator (phase 07). They are a fixed
 * enum rather than a lookup table because the public site filters on them
 * and a free-text column would make "شقة" and "شقه" two different filters.
 *
 * It lives in `catalog` rather than in `portfolio`, where it started, because
 * a second module now asks the same question: a lead names the kind of unit
 * before anything has been built in it. `catalog` is the vocabulary every
 * other module may import (ADR 51), and `crm` → `portfolio` is not an arrow
 * this architecture has. See ADR 57.
 */
enum PropertyType: string
{
    case Apartment = 'apartment';
    case Villa = 'villa';
    case Duplex = 'duplex';
    case Office = 'office';
    case Retail = 'retail';
    case Clinic = 'clinic';

    public function label(): string
    {
        return match ($this) {
            self::Apartment => 'شقة',
            self::Villa => 'فيلا',
            self::Duplex => 'دوبلكس',
            self::Office => 'مكتب',
            self::Retail => 'محل تجاري',
            self::Clinic => 'عيادة',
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
