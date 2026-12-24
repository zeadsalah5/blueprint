<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\ValueObjects\Money;
use Finishing\Sales\Data\QuotationTotals;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\QuotationOption;
use Finishing\Sales\Models\QuotationVersion;

/**
 * The only place a quotation is added up. The page sends which materials were
 * chosen and never a price, so there is no figure for a visitor to tamper with.
 */
final class CalculateQuotationTotal implements Action
{
    /**
     * @param  array<string, string>  $choices  option ULID by item ULID; an item left out keeps its default
     */
    public function handle(QuotationVersion $version, array $choices = []): QuotationTotals
    {
        $version->loadMissing('sections.items.options');

        $lines = $sections = $chosen = [];

        foreach ($version->sections as $section) {
            $sections[$section->ulid] = 0;

            foreach ($section->items as $item) {
                $option = isset($choices[$item->ulid])
                    ? $item->options->firstWhere('ulid', $choices[$item->ulid])
                    : $item->options->first();

                if (! $option instanceof QuotationOption) {
                    throw new QuotationRefused(QuotationProblem::UnknownChoice);
                }

                $line = self::line($option->unit_price, $item->quantity_milli);

                $lines[$item->ulid] = $line;
                $chosen[$item->ulid] = $option->ulid;
                $sections[$section->ulid] += $line;
            }
        }

        if (array_diff_key($choices, $chosen) !== []) {
            throw new QuotationRefused(QuotationProblem::UnknownChoice);
        }

        $subtotal = array_sum($lines);
        $tax = Money::fromPiasters($subtotal)->percentage($version->tax_rate)->piasters;

        return new QuotationTotals($subtotal, $tax, $subtotal + $tax, $lines, $sections, $chosen);
    }

    /** Rounded to the nearest piaster, half up, without a float. */
    public static function line(int $unitPrice, int $quantityMilli): int
    {
        return intdiv($unitPrice * $quantityMilli + 500, 1000);
    }
}
