<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * What a scanner concluded about one file.
 *
 * Three outcomes, not two. `Unchecked` exists because the shipped driver
 * cannot scan anything on this host, and collapsing that into "clean" would
 * let the pipeline — and later the admin screen — claim a check that never
 * happened. Code that cares about the difference can ask; code that only
 * wants "may I keep this" calls `isSafeToKeep()`.
 */
enum FileScanResult: string
{
    /** A scanner looked at it and found nothing. */
    case Clean = 'clean';

    /** A scanner looked at it and found something. Refuse it. */
    case Infected = 'infected';

    /** No scanner was available. Nothing is known either way. */
    case Unchecked = 'unchecked';

    /**
     * Whether the file may be stored.
     *
     * `Unchecked` passes, because on a host that cannot scan, the alternative
     * is refusing every upload — and the validation around this (real MIME
     * type, extension allow-list, size cap, GD re-encode) is what the decision
     * actually rests on. `Infected` never passes.
     */
    public function isSafeToKeep(): bool
    {
        return $this !== self::Infected;
    }

    /** Whether a scanner actually examined the file. */
    public function wasScanned(): bool
    {
        return $this !== self::Unchecked;
    }
}
