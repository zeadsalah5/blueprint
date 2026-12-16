<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/**
 * An icon, a title and a line of text — the shape the design reuses for the
 * hero scope strip, the "why us" list, the property types and an area's local
 * notes. One DTO rather than four identical ones.
 */
class IconItemData extends Data
{
    public function __construct(
        public ?string $icon,
        public string $title,
        public ?string $text,
    ) {}
}
