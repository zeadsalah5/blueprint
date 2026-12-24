<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Core\ValueObjects\Money;

/** A range as a person reads it, with the currency where each language puts it. */
final class PriceText
{
    public static function range(int $min, int $max, ?string $locale = null): string
    {
        $from = Money::fromPiasters($min)->format(withCurrency: false);

        return $min === $max
            ? (string) __('calc.amount', ['amount' => $from], $locale)
            : (string) __('calc.range', ['min' => $from, 'max' => Money::fromPiasters($max)->format(withCurrency: false)], $locale);
    }
}
