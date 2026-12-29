<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

final class PhoneNumber
{
    /** 01012345678 is +201012345678 to anyone outside Egypt. A short hotline has no such form and stays as it is. */
    public static function international(string $phone): string
    {
        $digits = (string) preg_replace('/[^0-9+]/', '', $phone);

        return (string) preg_replace(['/^00/', '/^0(?=[1-9]\d{7,})/'], ['+', '+20'], $digits);
    }
}
