<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Carbon\CarbonImmutable;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Core\Actions\Action;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Data\PriceIndexData;
use Finishing\Pricing\Models\PriceIndexSnapshot;
use Illuminate\Support\Collection;

/** The latest month, or null when it has nothing to say. */
final class GetPriceIndex implements Action
{
    public function handle(string $locale): ?PriceIndexData
    {
        $month = PriceIndexSnapshot::query()->max('month');
        /** @var Collection<int, PriceIndexSnapshot> $now */
        $now = $month === null ? collect() : PriceIndexSnapshot::query()->where('month', $month)->whereNotNull('per_sqm')->get();

        if ($month === null || $now->isEmpty()) {
            return null;
        }

        $levels = $slots = [];

        foreach (FinishingLevel::query()->whereKey($now->pluck('finishing_level_id'))->orderBy('sort')->orderBy('id')->get() as $level) {
            $levels[$level->id] = (string) $level->getTranslation('name', $locale);
            $slots[$level->id] = (int) array_search($level->key, QualityTier::cases(), true) + 1;
        }

        return new PriceIndexData(CarbonImmutable::parse((string) $month), $levels, $slots, $this->rows($now, array_keys($levels), $locale), $this->trend(CarbonImmutable::parse((string) $month), array_keys($levels)));
    }

    /**
     * @param  Collection<int, PriceIndexSnapshot>  $now
     * @param  list<int>  $levels
     * @return list<array{name: string|null, cells: array<int, array{price: Money, offers: int, from: string|null}|null>}>
     */
    private function rows(Collection $now, array $levels, string $locale): array
    {
        $figures = [];

        foreach ($now as $row) {
            $figures[$row->scope][$row->finishing_level_id] = ['price' => Money::fromPiasters((int) $row->per_sqm), 'offers' => (int) $row->offers];
        }

        $areas = Area::query()->orderBy('sort')->orderBy('id')->get()->keyBy('id');
        $rows = [['name' => null, 'cells' => []]];

        foreach ($levels as $level) {
            $cell = $figures[0][$level] ?? null;
            $rows[0]['cells'][$level] = $cell === null ? null : $cell + ['from' => null];
        }

        foreach ($areas as $area) {
            if (! isset($figures[$area->id])) {
                continue;
            }

            $cells = [];

            foreach ($levels as $level) {
                $cells[$level] = null;

                // Too few offers here: the nearest wider area that has enough, and the page says which.
                for ($place = $area; $place !== null && $cells[$level] === null; $place = $areas->get($place->parent_id ?? 0)) {
                    $cell = $figures[$place->id][$level] ?? null;
                    $cells[$level] = $cell === null ? null : $cell + ['from' => $place->is($area) ? null : (string) $place->getTranslation('name', $locale)];
                }
            }

            $rows[] = ['name' => (string) $area->getTranslation('name', $locale), 'cells' => $cells];
        }

        return $rows;
    }

    /**
     * @param  list<int>  $levels
     * @return list<array{level: int, points: list<array{month: CarbonImmutable, price: Money}>}>
     */
    private function trend(CarbonImmutable $month, array $levels): array
    {
        $past = PriceIndexSnapshot::query()->where('scope', 0)->whereNotNull('per_sqm')
            ->where('month', '>', $month->subYear()->toDateString())->orderBy('month')->get()->groupBy('finishing_level_id');
        $trend = [];

        foreach ($levels as $level) {
            $points = [];

            foreach ($past->get($level) ?? [] as $row) {
                $points[] = ['month' => CarbonImmutable::parse($row->month->toDateString()), 'price' => Money::fromPiasters((int) $row->per_sqm)];
            }

            // One month is a number and not a line.
            if (count($points) > 1) {
                $trend[] = ['level' => $level, 'points' => $points];
            }
        }

        return $trend;
    }
}
