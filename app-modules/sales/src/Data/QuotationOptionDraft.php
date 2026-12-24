<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Spatie\LaravelData\Data;

class QuotationOptionDraft extends Data
{
    public function __construct(
        public string $name,
        /** Piasters. */
        public int $unitPrice,
        public ?int $materialId = null,
    ) {}
}
