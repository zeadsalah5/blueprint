<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

/**
 * Whether GD can open a picture without exhausting the server's memory.
 *
 * A tiny file can declare enormous dimensions, and running out is a fatal
 * error and not an exception, so it has to be refused before GD is asked.
 */
final class ImageMemory
{
    /** GD holds about five bytes a pixel, and rotating a photo holds it twice. */
    private const int BYTES = 5;

    public static function canHold(int $width, int $height, int $target): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        $free = ($limit <= 0 ? 512 * 1024 * 1024 : $limit) - memory_get_usage(true);

        return $width * $height * self::BYTES * 2 + $target * $target * self::BYTES <= $free;
    }
}
