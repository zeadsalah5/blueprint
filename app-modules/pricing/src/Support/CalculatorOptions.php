<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Pricing\Models\EstimateTemplate;
use Finishing\Pricing\Models\EstimateTemplateItem;
use Finishing\Pricing\Models\PriceRule;
use Illuminate\Support\Collection;

/**
 * What the calculator can actually answer today.
 *
 * A type or level is offered only when everything it must count has a price,
 * so nobody answers four steps and is then told there is no result.
 */
final class CalculatorOptions
{
    /** @var Collection<int, EstimateTemplate>|null */
    private ?Collection $templates = null;

    /** @var Collection<string, PriceRule>|null */
    private ?Collection $book = null;

    /** @var Collection<int, FinishingLevel>|null */
    private ?Collection $levels = null;

    public function __construct(private readonly PriceBook $prices) {}

    /**
     * @return list<PropertyType>
     */
    public function propertyTypes(): array
    {
        return array_values(array_filter(
            PropertyType::cases(),
            fn (PropertyType $type): bool => $this->levels($type)->isNotEmpty(),
        ));
    }

    /**
     * @return Collection<int, FinishingLevel>
     */
    public function levels(PropertyType $type): Collection
    {
        $required = $this->items($type)->reject(static fn (EstimateTemplateItem $item): bool => $item->is_optional);

        if ($required->isEmpty()) {
            return new Collection;
        }

        $this->levels ??= FinishingLevel::query()->active()->orderBy('sort')->get()->toBase();

        return $this->levels
            ->filter(fn (FinishingLevel $level): bool => $required->every(
                fn (EstimateTemplateItem $item): bool => $this->isPriced($item, $level->id)
            ))
            ->values();
    }

    /**
     * The optional work that has a price at this level.
     *
     * @return Collection<int, EstimateTemplateItem>
     */
    public function extras(PropertyType $type, int $levelId): Collection
    {
        return $this->items($type)
            ->filter(fn (EstimateTemplateItem $item): bool => $item->is_optional && $this->isPriced($item, $levelId))
            ->values();
    }

    /**
     * @return Collection<int, EstimateTemplateItem>
     */
    private function items(PropertyType $type): Collection
    {
        $this->templates ??= EstimateTemplate::query()->active()->with('items.service')->get()->toBase();

        return $this->templates
            ->first(static fn (EstimateTemplate $template): bool => $template->property_type === $type)
            ?->items->toBase() ?? new Collection;
    }

    private function isPriced(EstimateTemplateItem $item, int $levelId): bool
    {
        $this->book ??= $this->prices->current();

        return $item->service !== null
            && PriceBook::find($this->book, $item->service_id, $levelId, $item->unit) !== null;
    }
}
