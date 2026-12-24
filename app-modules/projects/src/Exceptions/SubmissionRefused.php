<?php

declare(strict_types=1);

namespace Finishing\Projects\Exceptions;

use RuntimeException;

/** Sending the same thing again will not help. The message is shown to the supervisor. */
final class SubmissionRefused extends RuntimeException
{
    public static function unsupported(): self
    {
        return new self((string) __('field.refused'));
    }

    public static function notYours(): self
    {
        return new self((string) __('field.refused'));
    }

    public static function notYourProject(): self
    {
        return new self((string) __('field.notYourProject'));
    }

    public static function orphan(): self
    {
        return new self((string) __('field.orphanPhoto'));
    }

    public static function unreadable(): self
    {
        return new self((string) __('field.badPhoto'));
    }
}
