<?php

declare(strict_types=1);

namespace Finishing\Sales\Exceptions;

use Finishing\Sales\Enums\ContractProblem;
use RuntimeException;

final class ContractRefused extends RuntimeException
{
    public function __construct(public readonly ContractProblem $problem)
    {
        parent::__construct('Contract refused: '.$problem->value);
    }
}
