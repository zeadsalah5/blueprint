<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Core\ValueObjects\Money;

/** Piasters as the customer reads them, with the currency where each language puts it. */
final class Amount
{
    public static function text(int $piasters, ?string $locale = null): string
    {
        return (string) __('calc.amount', ['amount' => Money::fromPiasters($piasters)->format(withCurrency: false)], $locale);
    }
}
