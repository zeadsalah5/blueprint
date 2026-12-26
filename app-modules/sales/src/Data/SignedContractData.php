<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

/** Amounts in piasters. */
final readonly class SignedContractData
{
    /**
     * @param  list<array{ulid: string, name: string, amount: int, extra: bool, tax_rate: int|null}>  $payments  The tax
     *                                                                                                           rate inside the amount, in basis points. Null for extra work, whose approval does not state one.
     */
    public function __construct(
        public string $reference,
        public int $signedTotal,
        public int $extras,
        public array $payments,
    ) {}

    public function total(): int
    {
        return $this->signedTotal + $this->extras;
    }
}
