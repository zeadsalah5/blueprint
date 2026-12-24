<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Data\PriceData;
use Finishing\Pricing\Events\PriceChanged;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;

/**
 * Sets, changes or withdraws a price. The one way a price rule is created.
 *
 * It only ever adds a row. A date in the past is refused, because it would
 * change what the price was on a day someone may already have been quoted.
 */
final class SetPrice implements Action
{
    public function handle(PriceData $data, ?int $byUserId = null): PriceRule
    {
        if (($data->minPrice === null) !== ($data->maxPrice === null)) {
            throw new InvalidArgumentException('A price needs both ends of its range, or neither.');
        }

        if ($data->minPrice !== null && ($data->minPrice <= 0 || $data->minPrice > $data->maxPrice)) {
            throw new InvalidArgumentException('The lowest price must be above zero and no higher than the highest.');
        }

        if ($data->effectiveFrom < PriceBook::today()) {
            throw new InvalidArgumentException('A price cannot start in the past.');
        }

        [$rule, $event] = DB::transaction(static function () use ($data, $byUserId): array {
            $previous = PriceRule::query()
                ->where('service_id', $data->serviceId)
                ->where('finishing_level_id', $data->finishingLevelId)
                ->where('unit', $data->unit)
                ->where('effective_from', '<=', $data->effectiveFrom)
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();

            $rule = PriceRule::query()->create([
                'service_id' => $data->serviceId,
                'finishing_level_id' => $data->finishingLevelId,
                'unit' => $data->unit,
                'min_price' => $data->minPrice,
                'max_price' => $data->maxPrice,
                'effective_from' => $data->effectiveFrom,
                'note' => $data->note,
                'created_by' => $byUserId,
            ]);

            $event = new PriceChanged(
                priceRuleId: $rule->id,
                serviceId: $rule->service_id,
                finishingLevelId: $rule->finishing_level_id,
                unit: $rule->unit->value,
                oldMin: $previous?->min_price?->piasters,
                oldMax: $previous?->max_price?->piasters,
                newMin: $data->minPrice,
                newMax: $data->maxPrice,
                effectiveFrom: $data->effectiveFrom,
            );

            activity()
                ->performedOn($rule)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('تغيير سعر');

            return [$rule, $event];
        });

        Event::dispatch($event);

        return $rule;
    }
}
