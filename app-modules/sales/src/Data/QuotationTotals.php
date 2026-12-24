<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Spatie\LaravelData\Data;

/** Everything in piasters. */
class QuotationTotals extends Data
{
    public function __construct(
        public int $subtotal,
        public int $tax,
        public int $total,
        /** @var array<string, int> line total by item ULID */
        public array $lines,
        /** @var array<string, int> section total by section ULID */
        public array $sections,
        /** @var array<string, string> the option in force by item ULID */
        public array $choices,
    ) {}

    /**
     * @return list<array{item: string, option: string}>
     */
    public function choiceList(): array
    {
        return array_map(
            static fn (string $item, string $option): array => ['item' => $item, 'option' => $option],
            array_keys($this->choices),
            array_values($this->choices),
        );
    }
}
