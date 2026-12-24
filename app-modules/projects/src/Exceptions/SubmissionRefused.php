<?php

declare(strict_types=1);

namespace Finishing\Projects\Exceptions;

use RuntimeException;

/** Sending the same thing again will not help. */
final class SubmissionRefused extends RuntimeException
{
    public static function unsupported(): self
    {
        return new self('Nothing here records that kind of submission.');
    }

    public static function notYours(): self
    {
        return new self('That submission belongs to someone else.');
    }
}
