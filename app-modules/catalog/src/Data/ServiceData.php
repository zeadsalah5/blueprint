<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\ServiceCardVariant;
use Spatie\LaravelData\Data;

/**
 * Everything needed to create or update a service.
 *
 * Data crosses a boundary as a DTO, never as an array (CLAUDE.md), so the
 * Action never has to guess whether a key is present or what type it holds.
 *
 * `startingPrice` is integer piasters or null. It is an int here rather than a
 * Money because the DTO is also built straight from a Filament form, and the
 * MoneyCast on the model is the one place the conversion belongs.
 */
final class ServiceData extends Data
{
    /**
     * @param  array<string, string>  $name  keyed by locale: ar, en
     * @param  array<string, string>|null  $summary
     * @param  array<int, mixed>|null  $body  Filament Builder blocks — one JSON
     *                                        document whose shape the public template owns, so it is
     *                                        deliberately not typed further here
     */
    public function __construct(
        public readonly int $serviceCategoryId,
        public readonly array $name,
        public readonly string $slug,
        public readonly ?array $summary = null,
        public readonly ?array $body = null,
        public readonly ?int $startingPrice = null,
        public readonly ?PriceUnit $priceUnit = null,
        public readonly ServiceCardVariant $cardVariant = ServiceCardVariant::Standard,
        public readonly bool $isFeatured = false,
        public readonly int $sort = 0,
    ) {}

    /**
     * The model attributes this DTO maps to. Kept here rather than in the
     * Action so create and update cannot drift apart.
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'service_category_id' => $this->serviceCategoryId,
            'name' => $this->name,
            'summary' => $this->summary,
            'slug' => $this->slug,
            'body' => $this->body,
            'starting_price' => $this->startingPrice,
            'price_unit' => $this->priceUnit,
            'card_variant' => $this->cardVariant,
            'is_featured' => $this->isFeatured,
            'sort' => $this->sort,
        ];
    }
}
