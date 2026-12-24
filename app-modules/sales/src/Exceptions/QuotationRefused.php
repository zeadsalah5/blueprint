<?php

declare(strict_types=1);

namespace Finishing\Sales\Exceptions;

use Finishing\Sales\Enums\QuotationProblem;
use RuntimeException;

final class QuotationRefused extends RuntimeException
{
    public function __construct(public readonly QuotationProblem $problem)
    {
        parent::__construct('Quotation refused: '.$problem->value);
    }
}
