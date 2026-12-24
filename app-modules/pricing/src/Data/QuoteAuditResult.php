<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Spatie\LaravelData\Data;

/**
 * A finished audit. Every amount is piasters.
 *
 * Lines are lists of `key` and `amount`, never a keyed map: this is stored as
 * JSON, and MySQL reorders object keys (ADR 35).
 */
class QuoteAuditResult extends Data
{
    /** The hidden items shown with their amounts. The rest are named only. */
    public const array OPEN_ITEMS = ['ac', 'waterproofing', 'hauling'];

    public function __construct(
        /** @var array<int, array{key: string, amount: int}> */
        public array $base,
        /** @var array<int, array{key: string, amount: int}> */
        public array $hidden,
        public int $direct,
        public int $costPlus,
        public int $costPlusMin,
        public int $costPlusMax,
        public int $costPlusPerSqm,
        public int $package,
        public int $packageMin,
        public int $packageMax,
        public int $packagePerSqm,
        public int $savings,
        public int $hiddenTotal,
        public int $trueCostPlus,
        public int $truePackage,
        /** Basis points, so the labels name the margin that was applied. */
        public int $supervisionRate,
        public int $packageRate,
        public string $ratesUpdated,
        public ?QuoteRiskResult $risk = null,
    ) {}

    /**
     * @return list<array{key: string, amount: int}>
     */
    public function openItems(): array
    {
        return array_values(array_filter($this->hidden, static fn (array $item): bool => in_array($item['key'], self::OPEN_ITEMS, true)));
    }

    /**
     * Names without amounts. A blurred number is still in the page source, so
     * the page is never handed these figures at all.
     *
     * @return list<string>
     */
    public function lockedKeys(): array
    {
        return array_values(array_diff(array_column($this->hidden, 'key'), self::OPEN_ITEMS));
    }

    /** The package's advertised price as a share of its real one, in whole percent. */
    public function advertisedShare(): int
    {
        return $this->truePackage === 0 ? 100 : (int) round($this->package * 100 / $this->truePackage);
    }
}
