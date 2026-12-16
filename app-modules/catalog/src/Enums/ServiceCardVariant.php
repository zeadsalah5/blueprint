<?php

declare(strict_types=1);

namespace Finishing\Catalog\Enums;

/**
 * The shapes a service card takes in the design.
 *
 * The homepage and the services index each fix their own composition — the
 * boards hard-code which slot is the hero and which is the dark half-width
 * card — so this is the shape a card takes anywhere the layout leaves the
 * choice open, and the full set `<x-service.card>` knows how to draw.
 *
 * `Standard` is the column default from phase 02 and draws the same card as
 * `Compact`; it exists so no existing row has to be rewritten to introduce
 * this enum.
 */
enum ServiceCardVariant: string
{
    case Standard = 'standard';
    case Feature = 'feature';
    case Tall = 'tall';
    case Compact = 'compact';
    case Text = 'text';
    case Dark = 'dark';
    case Wide = 'wide';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'عادي',
            self::Feature => 'بارز',
            self::Tall => 'طويل',
            self::Compact => 'مختصر',
            self::Text => 'نص فقط',
            self::Dark => 'داكن',
            self::Wide => 'عريض',
        };
    }

    /** The Blade variant name; Standard is an alias of Compact. */
    public function template(): string
    {
        return $this === self::Standard ? self::Compact->value : $this->value;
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
