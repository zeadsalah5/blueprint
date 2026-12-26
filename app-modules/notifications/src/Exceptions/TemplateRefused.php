<?php

declare(strict_types=1);

namespace Finishing\Notifications\Exceptions;

use RuntimeException;

/** The message is for the person editing. */
final class TemplateRefused extends RuntimeException
{
    /** @param list<string> $names */
    public static function unknown(array $names): self
    {
        return new self('الكلمات دي مش معروفة في الرسالة دي: '.self::list($names).'. استخدم اللي في القايمة بس.');
    }

    /** @param list<string> $names */
    public static function missing(array $names): self
    {
        return new self('الرسالة ناقصها: '.self::list($names).'. من غيرها العميل مش هيفهم الرسالة عن إيه.');
    }

    public static function broken(): self
    {
        return new self('فيه قوس { أو } ناقص التاني بتاعه.');
    }

    /** @param list<string> $names */
    private static function list(array $names): string
    {
        return implode('، ', array_map(static fn (string $name): string => '{'.$name.'}', $names));
    }
}
