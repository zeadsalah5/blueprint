<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Illuminate\Support\HtmlString;

/**
 * Text with an account number in it, safe to show inside Arabic.
 *
 * Between Arabic words "0000 1111 2222" is drawn "2222 1111 0000", because each
 * group counts as a word of its own. Somebody would send money to that.
 */
final class SpacedNumbers
{
    private const string PATTERN = '/[A-Za-z0-9]*[0-9٠-٩](?:[ \-][A-Za-z0-9]*[0-9٠-٩])+/u';

    public static function html(string $text): HtmlString
    {
        return new HtmlString((string) preg_replace(self::PATTERN, '<span dir="ltr">$0</span>', e($text)));
    }
}
