<?php

declare(strict_types=1);

namespace Finishing\Crm\Exceptions;

use RuntimeException;

/** A visitor's file was refused. `$reason` is the `quote.file.*` message key. */
final class RejectedUpload extends RuntimeException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct("Upload rejected: {$reason}.");
    }

    public static function type(): self
    {
        return new self('badType');
    }

    public static function unreadable(): self
    {
        return new self('unreadable');
    }

    public static function dimensions(): self
    {
        return new self('dimensions');
    }

    public static function infected(): self
    {
        return new self('infected');
    }
}
