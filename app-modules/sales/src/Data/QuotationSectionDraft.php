<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Spatie\LaravelData\Data;

class QuotationSectionDraft extends Data
{
    public function __construct(
        public string $name,
        /** @var array<int, QuotationItemDraft> */
        public array $items,
    ) {}
}
