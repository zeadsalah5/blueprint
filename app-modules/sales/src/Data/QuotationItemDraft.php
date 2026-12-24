<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Finishing\Catalog\Enums\PriceUnit;
use Spatie\LaravelData\Data;

class QuotationItemDraft extends Data
{
    public function __construct(
        public string $name,
        public PriceUnit $unit,
        /** Thousandths of the unit. */
        public int $quantityMilli,
        /** @var array<int, QuotationOptionDraft> the first is the default */
        public array $options,
        public ?int $serviceId = null,
        public ?int $levelId = null,
        public ?string $levelName = null,
    ) {}
}
