<?php

declare(strict_types=1);

namespace Finishing\Identity\Exceptions;

use RuntimeException;

final class LoginCodeRefused extends RuntimeException
{
    private function __construct(string $message, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }

    /** Wrong, expired, used, or for a number we do not know. It never says which. */
    public static function wrong(): self
    {
        return new self('That code does not sign anyone in.');
    }

    public static function tooMany(int $seconds): self
    {
        return new self('Too many tries.', $seconds);
    }
}
