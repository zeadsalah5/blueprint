<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** A QR code as a PNG, for print. */
final class QrImage
{
    public static function png(string $text): string
    {
        // Quartile: still readable with a fold or a stain across it.
        return (string) (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::Q,
            'scale' => 10,
            'quietzoneSize' => 4,
        ])))->render($text);
    }
}
