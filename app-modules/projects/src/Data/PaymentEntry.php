<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Carbon\CarbonInterface;
use Finishing\Projects\Enums\PaymentMethod;

/** Money somebody says has arrived. */
final readonly class PaymentEntry
{
    /**
     * @param  int  $amount  In piasters.
     * @param  CarbonInterface  $paidOn  The day in Cairo.
     */
    public function __construct(
        public int $amount,
        public PaymentMethod $method,
        public CarbonInterface $paidOn,
        public ?string $bankReference = null,
        public ?string $note = null,
    ) {}
}
