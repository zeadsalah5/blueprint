<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * One label/value pair in a facts strip — the three figures under a service
 * title, the five under an area name.
 *
 * A fact only exists once it has a value: every builder of these drops the
 * pair rather than printing a label with an em dash, which is the "a stat with
 * no value is hidden, never faked" rule applied below the stats strip too.
 */
class FactData extends Data
{
    public function __construct(
        public string $label,
        public string $value,
    ) {}
}
