<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Data\EstimateInput;
use Finishing\Pricing\Data\EstimateLine;
use Finishing\Pricing\Data\EstimateResult;
use Finishing\Pricing\Models\EstimateTemplate;
use Finishing\Pricing\Models\EstimateTemplateItem;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Support\Collection;

/**
 * Turns a unit's size into a price range, from the prices in force today.
 *
 * Returns null when any line it must count has no price. Leaving the line out
 * would give the customer a total that is quietly too low, which is worse
 * than giving none.
 */
final class CalculateEstimate implements Action
{
    /** EGP 50. Finer than that claims a precision an estimate does not have. */
    private const int STEP = 50_00;

    public function __construct(private readonly PriceBook $prices) {}

    public function handle(EstimateInput $input): ?EstimateResult
    {
        $template = EstimateTemplate::query()
            ->active()
            ->with('items.service.category')
            ->where('property_type', $input->propertyType)
            ->first();

        if ($template === null) {
            return null;
        }

        $book = $this->prices->current();
        $lines = [];

        foreach ($template->items as $item) {
            if ($item->is_optional && ! in_array($item->ulid, $input->extras, true)) {
                continue;
            }

            $quantity = $item->quantityMilli($input->sqm, $input->rooms, $input->bathrooms);

            // A studio with no separate room simply has none of the per-room work.
            if ($quantity === 0) {
                continue;
            }

            $line = $this->line($item, $input->finishingLevelId, $quantity, $book);

            if ($line === null) {
                return null;
            }

            $lines[] = $line;
        }

        if ($lines === []) {
            return null;
        }

        return new EstimateResult(
            lines: $lines,
            totalMin: array_sum(array_map(static fn (EstimateLine $line): int => $line->totalMin, $lines)),
            totalMax: array_sum(array_map(static fn (EstimateLine $line): int => $line->totalMax, $lines)),
        );
    }

    /**
     * @param  Collection<string, PriceRule>  $book
     */
    private function line(EstimateTemplateItem $item, int $levelId, int $quantity, Collection $book): ?EstimateLine
    {
        $rule = PriceBook::find($book, $item->service_id, $levelId, $item->unit);
        $service = $item->service;

        if ($rule === null || $rule->min_price === null || $rule->max_price === null || $service === null) {
            return null;
        }

        $min = $rule->min_price->piasters;
        $max = $rule->max_price->piasters;
        $exactMin = intdiv($min * $quantity + 500, 1000);
        $exactMax = intdiv($max * $quantity + 500, 1000);

        /** @var array<string, string> $name */
        $name = $service->getTranslations('name');
        /** @var array<string, string> $section */
        $section = $service->category?->getTranslations('name') ?? $name;

        return new EstimateLine(
            serviceId: $service->id,
            name: $name,
            section: $section,
            unit: $item->unit,
            quantityMilli: $quantity,
            unitMin: $min,
            unitMax: $max,
            // Rounded outwards, so the range never claims to be tighter than
            // it is. A line under one step keeps its exact figure, not zero.
            totalMin: intdiv($exactMin, self::STEP) * self::STEP ?: $exactMin,
            totalMax: intdiv($exactMax + self::STEP - 1, self::STEP) * self::STEP,
            isOptional: $item->is_optional,
        );
    }
}
