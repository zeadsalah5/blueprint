<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * One execution stage from a service's `stages` Builder block.
 *
 * `durationDays` is nullable and usually null. The design prints "[المدة]" as
 * a visible placeholder there, and the real figure belongs in the customer's
 * quote, where it depends on area and level — not on a page that would turn it
 * into a promise.
 */
class StageData extends Data
{
    public function __construct(
        public int $number,
        public string $title,
        public ?string $text,
        public ?string $output,
        public ?int $durationDays,
    ) {}

    public function label(): string
    {
        return str_pad((string) $this->number, 2, '0', STR_PAD_LEFT);
    }
}
