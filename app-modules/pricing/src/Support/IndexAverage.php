<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

/** The average the index publishes, or nothing at all. */
final class IndexAverage
{
    /** The owner's rule, 2026-12-26: fewer than this would describe a few customers and not a market. */
    public const int ENOUGH = 10;

    /** EGP 50, in piasters. Finer than this would claim more than the sample can. */
    private const int STEP = 5_000;

    /**
     * @param  list<int>  $values
     * @return array{int, int}|null [average, how many it is of]
     */
    public static function of(array $values): ?array
    {
        $kept = self::withoutOutliers($values);

        return count($kept) < self::ENOUGH ? null
            : [(int) round(array_sum($kept) / count($kept) / self::STEP) * self::STEP, count($kept)];
    }

    /**
     * Tukey's fences: past one and a half times the middle half's spread.
     *
     * @param  list<int>  $values
     * @return list<int>
     */
    private static function withoutOutliers(array $values): array
    {
        if ($values === []) {
            return [];
        }

        sort($values);
        [$low, $high] = [self::quartile($values, 0.25), self::quartile($values, 0.75)];
        $reach = 1.5 * ($high - $low);

        return array_values(array_filter($values, static fn (int $value): bool => $value >= $low - $reach && $value <= $high + $reach));
    }

    /** @param non-empty-list<int> $sorted */
    private static function quartile(array $sorted, float $part): float
    {
        $at = (count($sorted) - 1) * $part;
        $below = (int) floor($at);
        $next = $sorted[min($below + 1, count($sorted) - 1)];

        return $sorted[$below] + ($at - $below) * ($next - $sorted[$below]);
    }
}
