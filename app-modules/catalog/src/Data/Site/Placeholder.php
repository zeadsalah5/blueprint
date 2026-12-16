<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

/**
 * Picks which of the design's nine placeholder frames a record draws while it
 * has no photograph.
 *
 * Deterministic from the slug, so the same card keeps the same frame between
 * requests and between the two locales — a frame that changed on reload would
 * read as a loading glitch. CRC32 rather than a random pick for the same
 * reason, and nine because the boards define .v1 … .v9.
 */
final class Placeholder
{
    public const int COUNT = 9;

    public static function forSlug(string $slug): string
    {
        return 'v'.(crc32($slug) % self::COUNT + 1);
    }
}
