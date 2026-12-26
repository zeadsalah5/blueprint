<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Carbon\CarbonImmutable;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Data\PriceIndexData;

/** Where everything goes on the chart. The page draws it, with no script. */
final class TrendChart
{
    public const int WIDTH = 360;

    public const int HEIGHT = 220;

    private const int LEFT = 50;

    private const int RIGHT = 348;

    private const int TOP = 14;

    private const int BOTTOM = 190;

    /**
     * @return array{ticks: list<array{y: float, label: string}>, months: list<array{x: float, month: CarbonImmutable}>, lines: list<array{slot: int, name: string, path: string, dots: list<array{x: float, y: float, month: CarbonImmutable, price: Money}>}>}|null
     */
    public static function of(PriceIndexData $index): ?array
    {
        $months = [];
        $prices = [];

        foreach ($index->trend as $line) {
            foreach ($line['points'] as $point) {
                $months[$point['month']->format('Y-m')] = $point['month'];
                $prices[] = $point['price']->piasters;
            }
        }

        if ($prices === []) {
            return null;
        }

        ksort($months);
        $months = array_values($months);
        [$first, $last] = [$months[0], $months[count($months) - 1]];
        $span = max(1, self::between($first, $last));
        $step = self::step(max($prices));
        $top = (int) ceil(max($prices) / $step) * $step;
        $x = static fn (CarbonImmutable $month): float => round(self::LEFT + (self::RIGHT - self::LEFT) * self::between($first, $month) / $span, 1);
        // From zero, so a small rise does not look like a big one.
        $y = static fn (int $price): float => round(self::BOTTOM - (self::BOTTOM - self::TOP) * $price / $top, 1);
        $ticks = [];

        for ($at = 0; $at <= $top; $at += $step) {
            $ticks[] = ['y' => $y($at), 'label' => Money::fromPiasters($at)->format(withCurrency: false)];
        }

        $lines = [];

        foreach ($index->trend as $line) {
            $dots = array_map(static fn (array $point): array => $point + ['x' => $x($point['month']), 'y' => $y($point['price']->piasters)], $line['points']);
            $lines[] = [
                'slot' => $index->slots[$line['level']], 'name' => $index->levels[$line['level']], 'dots' => $dots,
                'path' => 'M'.implode('L', array_map(static fn (array $dot): string => $dot['x'].' '.$dot['y'], $dots)),
            ];
        }

        return ['ticks' => $ticks, 'months' => array_map(static fn (CarbonImmutable $month): array => ['x' => $x($month), 'month' => $month], [$first, $last]), 'lines' => $lines];
    }

    private static function between(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return ($to->year - $from->year) * 12 + $to->month - $from->month;
    }

    /** A round number that cuts the height into two to five. */
    private static function step(int $max): int
    {
        $size = 10 ** (int) floor(log10($max));

        foreach ([0.2, 0.5, 1, 2, 5] as $by) {
            if ($max / ($size * $by) <= 5) {
                return (int) ($size * $by);
            }
        }

        return $size * 10;
    }
}
