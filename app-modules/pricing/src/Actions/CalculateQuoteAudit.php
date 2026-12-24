<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Data\QuoteAuditInput;
use Finishing\Pricing\Data\QuoteAuditResult;
use Finishing\Pricing\Enums\UnitState;
use Finishing\Pricing\Support\AuditorRateBook;
use Finishing\Pricing\Support\AuditorRates;

/**
 * What a flat should cost, under both kinds of contract, and what the
 * advertised price usually leaves out.
 *
 * Integers throughout: piasters times basis points, rounded half up.
 */
final class CalculateQuoteAudit implements Action
{
    public function __construct(
        private readonly AuditorRateBook $book,
        private readonly DetectQuoteRisk $risk,
    ) {}

    public function handle(QuoteAuditInput $input): QuoteAuditResult
    {
        $rates = $this->book->current();

        $base = $this->base($input, $rates);
        $hidden = $this->hidden($input, $rates);

        $direct = array_sum(array_column($base, 'amount'));
        $hiddenTotal = array_sum(array_column($hidden, 'amount'));

        $costPlus = self::pounds(self::scale($direct, 10_000 + $rates->get('supervision_rate')));
        $package = self::pounds(self::scale($direct, 10_000 + $rates->get('package_rate')));

        $variance = $rates->get('range_variance');
        $low = static fn (int $total): int => self::pounds(self::scale($total, 10_000 - $variance));
        $high = static fn (int $total): int => self::pounds(self::scale($total, 10_000 + $variance));

        return new QuoteAuditResult(
            base: $base,
            hidden: $hidden,
            direct: $direct,
            costPlus: $costPlus,
            costPlusMin: $low($costPlus),
            costPlusMax: $high($costPlus),
            costPlusPerSqm: self::pounds((int) round($costPlus / $input->area)),
            package: $package,
            packageMin: $low($package),
            packageMax: $high($package),
            packagePerSqm: self::pounds((int) round($package / $input->area)),
            savings: $package - $costPlus,
            hiddenTotal: $hiddenTotal,
            trueCostPlus: $costPlus + $hiddenTotal,
            truePackage: $package + $hiddenTotal,
            supervisionRate: $rates->get('supervision_rate'),
            packageRate: $rates->get('package_rate'),
            ratesUpdated: $rates->lastUpdated,
            risk: $this->risk->handle($input->competitorQuote, $costPlus, $rates),
        );
    }

    /**
     * @return list<array{key: string, amount: int}>
     */
    private function base(QuoteAuditInput $input, AuditorRates $rates): array
    {
        $area = $input->area;
        $tier = $rates->get($input->tier->value);

        // Rough-in is only partly needed when the developer already did it.
        $rough = static fn (string $rate, string $factor): int => self::scale(
            $rates->get($rate),
            $input->unitState === UnitState::SemiFinished ? $rates->get($factor) : 10_000,
        );

        $plaster = $area * match ($input->unitState) {
            UnitState::RedBrick => $rates->get('plaster_red_brick'),
            UnitState::SemiFinished => $rates->get('plaster_semi_finished'),
            UnitState::Renovation => $rates->get('plaster_red_brick') + $rates->get('demolition_renovation'),
        };

        // Rooms, bathrooms, and one for the kitchen or the corridor.
        $doors = $input->rooms + $input->bathrooms + 1;

        return [
            ['key' => 'plaster', 'amount' => $plaster],
            ['key' => 'electric', 'amount' => $area * $rough('elec_rough', 'elec_rough_semi_factor') + self::scale($area * $rates->get('elec_finish'), $tier)],
            ['key' => 'flooring', 'amount' => self::scale($area * $rates->get('flooring'), $tier)],
            ['key' => 'painting', 'amount' => self::scale($area * $rates->get('painting'), $tier)],
            ['key' => 'gypsum', 'amount' => self::scale($area * $rates->get('gypsum'), $tier)],
            ['key' => 'bathrooms', 'amount' => $input->bathrooms * ($rough('bath_rough', 'bath_rough_semi_factor') + self::scale($rates->get('bath_finish'), $tier))],
            ['key' => 'kitchen', 'amount' => $rough('kitchen_rough', 'kitchen_rough_semi_factor') + self::scale($rates->get('kitchen_finish'), $tier)],
            ['key' => 'doors', 'amount' => self::scale($doors * $rates->get('door_unit'), $tier)],
        ];
    }

    /**
     * An item that costs nothing for this flat is left out, not shown as zero.
     *
     * @return list<array{key: string, amount: int}>
     */
    private function hidden(QuoteAuditInput $input, AuditorRates $rates): array
    {
        $area = $input->area;

        $items = [
            ['key' => 'ac', 'amount' => $input->acUnits * $rates->get('ac_piping_per_unit')],
            ['key' => 'waterproofing', 'amount' => ($input->bathrooms + 1) * $rates->get('waterproofing_per_wet_area')],
            ['key' => 'hauling', 'amount' => $area * $rates->get($input->hasElevator ? 'hauling_per_sqm_with_elevator' : 'hauling_per_sqm_no_elevator')],
            ['key' => 'extraElectric', 'amount' => $area * $rates->get('extra_elec_points_per_sqm')],
            ['key' => 'aluminum', 'amount' => $input->needsAluminum
                ? self::pounds(self::scale($area * $rates->get('aluminum_per_sqm'), $rates->get($input->tier->value)))
                : 0],
            ['key' => 'design', 'amount' => $area * $rates->get('design_3d_per_sqm') + $rates->get('compound_permits_fixed')],
            ['key' => 'accessories', 'amount' => $rates->get('accessories_base') + $input->bathrooms * $rates->get('accessories_per_bath')],
        ];

        return array_values(array_filter($items, static fn (array $item): bool => $item['amount'] > 0));
    }

    private static function scale(int $piasters, int $basisPoints): int
    {
        return intdiv($piasters * $basisPoints + 5_000, 10_000);
    }

    /** To the nearest whole pound. */
    private static function pounds(int $piasters): int
    {
        return intdiv($piasters + 50, 100) * 100;
    }
}
