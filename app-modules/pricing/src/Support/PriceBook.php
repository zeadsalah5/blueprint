<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Pricing\Models\PriceRule;
use Illuminate\Support\Collection;

/**
 * The prices in force today.
 *
 * Never cached: a price changed in the panel has to show on the site at once,
 * and the table holds a few hundred rows at most.
 *
 * "Today" is Cairo's. A price effective from the first of the month starts at
 * midnight there, not two hours later when UTC catches up.
 */
final class PriceBook
{
    /**
     * Every price in force, keyed by `PriceRule::key()`. Withdrawn ones are
     * left out.
     *
     * @return Collection<string, PriceRule>
     */
    public function current(): Collection
    {
        return $this->latest()->reject(static fn (PriceRule $rule): bool => $rule->isWithdrawn());
    }

    /**
     * The last word on each price, withdrawals included.
     *
     * @return Collection<string, PriceRule>
     */
    public function latest(): Collection
    {
        return PriceRule::query()
            ->with(['service.category', 'finishingLevel'])
            ->where('effective_from', '<=', self::today())
            // Two changes on one day: the later one wins.
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get()
            ->keyBy(static fn (PriceRule $rule): string => $rule->key());
    }

    /**
     * The price for a level, or the one that covers every level.
     *
     * @param  Collection<string, PriceRule>  $book
     */
    public static function find(Collection $book, int $serviceId, int $levelId, PriceUnit $unit): ?PriceRule
    {
        return $book->get(PriceRule::keyFor($serviceId, $levelId, $unit))
            ?? $book->get(PriceRule::keyFor($serviceId, null, $unit));
    }

    public static function today(): string
    {
        return now('Africa/Cairo')->toDateString();
    }
}
