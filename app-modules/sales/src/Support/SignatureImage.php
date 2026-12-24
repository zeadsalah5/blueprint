<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Exceptions\ContractRefused;

/** The drawing, redrawn: what is stored is pixels this server wrote, not a file a visitor sent. */
final class SignatureImage
{
    private const int MAX_BYTES = 400_000;

    /** Below this, it is a stray tap and not a signature. */
    private const int MIN_INK = 60;

    public static function clean(string $dataUrl): string
    {
        $prefix = 'data:image/png;base64,';
        $raw = str_starts_with($dataUrl, $prefix) && strlen($dataUrl) <= self::MAX_BYTES
            ? base64_decode(substr($dataUrl, strlen($prefix)), true)
            : false;
        $size = $raw === false ? false : @getimagesizefromstring($raw);

        if ($raw === false || $size === false || $size[2] !== IMAGETYPE_PNG || $size[0] < 20 || $size[1] < 20 || $size[0] > 2400 || $size[1] > 1600) {
            throw new ContractRefused(ContractProblem::DrawingMissing);
        }

        $drawn = @imagecreatefromstring($raw);

        if ($drawn === false) {
            throw new ContractRefused(ContractProblem::DrawingMissing);
        }

        $width = 600;
        $height = max(1, intdiv($size[1] * $width, $size[0]));
        $page = imagecreatetruecolor($width, $height);
        imagefill($page, 0, 0, (int) imagecolorallocate($page, 255, 255, 255));
        imagecopyresampled($page, $drawn, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        $ink = 0;

        for ($y = 0; $y < $height; $y += 2) {
            for ($x = 0; $x < $width; $x += 2) {
                $ink += ((int) imagecolorat($page, $x, $y) & 0xFF) < 160 ? 1 : 0;
            }
        }

        if ($ink < self::MIN_INK) {
            throw new ContractRefused(ContractProblem::DrawingMissing);
        }

        ob_start();
        imagepng($page);

        return (string) ob_get_clean();
    }
}
