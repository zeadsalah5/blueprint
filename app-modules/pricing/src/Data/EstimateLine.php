<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Catalog\Enums\PriceUnit;
use Spatie\LaravelData\Data;

/** One priced line. Names carry both languages, so a saved estimate can be read in either. */
class EstimateLine extends Data
{
    public function __construct(
        public int $serviceId,
        /** @var array<string, string> */
        public array $name,
        /** @var array<string, string> */
        public array $section,
        public PriceUnit $unit,
        /** Thousandths of the unit. */
        public int $quantityMilli,
        public int $unitMin,
        public int $unitMax,
        public int $totalMin,
        public int $totalMax,
        public bool $isOptional,
    ) {}

    /** `12.5`, without the zeros nobody measured. */
    public function quantity(): string
    {
        $whole = number_format(intdiv($this->quantityMilli, 1000));
        $rest = rtrim(str_pad((string) ($this->quantityMilli % 1000), 3, '0', STR_PAD_LEFT), '0');

        return $rest === '' ? $whole : $whole.'.'.$rest;
    }
}
