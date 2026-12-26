<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Exceptions;

use Finishing\Aftercare\Enums\AftercareProblem;
use RuntimeException;

final class AftercareRefused extends RuntimeException
{
    public function __construct(public readonly AftercareProblem $problem)
    {
        parent::__construct($problem->message());
    }
}
