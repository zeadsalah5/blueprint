<?php

declare(strict_types=1);

namespace Finishing\Sales\Exceptions;

use Finishing\Sales\Enums\PublishProblem;
use RuntimeException;

final class CannotPublish extends RuntimeException
{
    public function __construct(public readonly PublishProblem $problem)
    {
        parent::__construct('Quotations cannot be switched on: '.$problem->value);
    }
}
