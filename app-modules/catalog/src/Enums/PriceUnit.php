<?php

declare(strict_types=1);

namespace Finishing\Catalog\Enums;

/**
 * What a price is measured per. The calculator in phase 07 multiplies a
 * quantity by a rate in one of these units, so the set is deliberately small
 * and matches how Egyptian finishing quotes are actually written.
 */
enum PriceUnit: string
{
    case SquareMetre = 'square_metre';
    case LinearMetre = 'linear_metre';
    case Room = 'room';
    /** An electrical point, a socket or a switch. */
    case Point = 'point';
    case Piece = 'piece';
    /** A whole job quoted as one number, not per unit. */
    case Job = 'job';

    public function label(): string
    {
        return match ($this) {
            self::SquareMetre => 'متر مربع',
            self::LinearMetre => 'متر طولي',
            self::Room => 'غرفة',
            self::Point => 'نقطة',
            self::Piece => 'قطعة',
            self::Job => 'مقطوعية',
        };
    }

    /** Short form used next to a price, e.g. "1,200 ج.م / م²". */
    public function abbreviation(): string
    {
        return match ($this) {
            self::SquareMetre => 'م²',
            self::LinearMetre => 'م.ط',
            self::Room => 'غرفة',
            self::Point => 'نقطة',
            self::Piece => 'قطعة',
            self::Job => 'مقطوعية',
        };
    }

    /**
     * The short form a visitor reads, in their language. `abbreviation()` is
     * the admin's Arabic wording; a price on an English page needs "m²".
     */
    public function publicAbbreviation(?string $locale = null): string
    {
        return (string) __('priceUnit.'.$this->value, locale: $locale);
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
