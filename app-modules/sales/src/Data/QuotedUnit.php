<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Finishing\Sales\Models\QuotationVersion;

/** The unit an offer is for. Internal: the customer's page does not show it. */
final readonly class QuotedUnit
{
    public const int SMALLEST = 20;

    public const int LARGEST = 5_000;

    public function __construct(
        public ?int $sizeSqm = null,
        public ?int $levelId = null,
        public bool $isWhole = false,
    ) {}

    public static function of(QuotationVersion $version): self
    {
        return new self($version->size_sqm, $version->finishing_level_id, $version->is_whole_unit);
    }

    /** @return array<string, int|bool|null> */
    public function columns(): array
    {
        return ['size_sqm' => $this->sizeSqm, 'finishing_level_id' => $this->levelId, 'is_whole_unit' => $this->isWhole];
    }
}
