<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/**
 * The outcome of one publish check, in words an editor can act on.
 *
 * `blocked` and `message` are separate from `measured` so the admin can show
 * "283 of 300 words" rather than only "too short" — a check that says what is
 * missing gets fixed; one that only says no gets worked around.
 */
class PublishCheckResult extends Data
{
    public function __construct(
        public string $key,
        public bool $passed,
        public string $message,
        /** What the check actually measured, for the admin's progress line. */
        public ?string $measured = null,
        /**
         * True when the check cannot run yet because the module behind it is
         * not built. Still a failure — it just has a different explanation.
         */
        public bool $unavailable = false,
    ) {}
}
