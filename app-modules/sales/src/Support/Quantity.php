<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

/** Quantities as thousandths, in and out of text, without a float. */
final class Quantity
{
    public const string PATTERN = '/^\d{1,7}(\.\d{1,3})?$/';

    public static function parse(string $text): int
    {
        [$whole, $rest] = array_pad(explode('.', trim($text), 2), 2, '');

        return (int) $whole * 1000 + (int) str_pad(substr($rest, 0, 3), 3, '0');
    }

    /** `12.5`, without the zeros nobody measured. */
    public static function text(int $milli, bool $thousands = true): string
    {
        $whole = $thousands ? number_format(intdiv($milli, 1000)) : (string) intdiv($milli, 1000);
        $rest = rtrim(str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT), '0');

        return $rest === '' ? $whole : $whole.'.'.$rest;
    }
}
