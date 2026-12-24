<?php

declare(strict_types=1);

namespace Finishing\Projects\Exceptions;

use Finishing\Projects\Enums\ProjectProblem;
use RuntimeException;

final class ProjectRefused extends RuntimeException
{
    public function __construct(public readonly ProjectProblem $problem)
    {
        parent::__construct($problem->message());
    }
}
