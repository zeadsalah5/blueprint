<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/**
 * One numbered step in a process timeline. The number is the position, derived
 * on read rather than stored, so re-ordering the steps in the admin cannot
 * leave a gap or a duplicate.
 */
class StepData extends Data
{
    public function __construct(
        public int $number,
        public string $title,
        public ?string $text,
    ) {}

    /** Zero-padded for display: the boards print 01 … 07. */
    public function label(): string
    {
        return str_pad((string) $this->number, 2, '0', STR_PAD_LEFT);
    }
}
