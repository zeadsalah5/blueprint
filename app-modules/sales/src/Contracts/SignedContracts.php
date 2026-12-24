<?php

declare(strict_types=1);

namespace Finishing\Sales\Contracts;

use Finishing\Sales\Data\ExtraWork;
use Finishing\Sales\Data\SignedContractData;

/** What the work on site needs from the contract behind it. */
interface SignedContracts
{
    public function find(int $contractId): ?SignedContractData;

    /**
     * Adds approved extra work beside the contract. The contract itself is not
     * touched. Asking twice with the same reference adds it once.
     */
    public function add(int $contractId, ExtraWork $work): void;

    /** The signed contract as a PDF. */
    public function contractPdf(int $contractId): ?string;

    /** The accepted quotation as a PDF. */
    public function quotationPdf(int $contractId): ?string;
}
