<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Carbon\CarbonImmutable;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Core\Actions\Action;
use Finishing\Pricing\Contracts\AcceptedOffers;
use Finishing\Pricing\Models\PriceIndexSnapshot;
use Finishing\Pricing\Support\IndexAverage;
use Finishing\Seo\Listeners\ClearSeoCaches;
use Illuminate\Support\Facades\DB;

/** Works out one month's index from the six months that end with it. Running it again writes the same rows. */
final class BuildPriceIndex implements Action
{
    public const int MONTHS = 6;

    public function __construct(
        private readonly AcceptedOffers $offers,
        private readonly ClearSeoCaches $seo,
    ) {}

    /** @return int How many averages the month has. */
    public function handle(CarbonImmutable $month): int
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'), 'Africa/Cairo');
        $end = $start->addMonth();
        $parents = Area::query()->pluck('parent_id', 'id')->all();
        $values = array_fill_keys(FinishingLevel::query()->active()->pluck('id')->all(), [0 => []]);

        foreach ($this->offers->between($end->subMonths(self::MONTHS)->utc(), $end->utc()) as $offer) {
            foreach (self::scopes($offer->areaId, $parents) as $scope) {
                $values[$offer->levelId][$scope][] = $offer->perSqm;
            }
        }

        $written = DB::transaction(static function () use ($start, $values): int {
            PriceIndexSnapshot::query()->where('month', $start->toDateString())->delete();
            $written = 0;

            foreach ($values as $level => $scopes) {
                foreach ($scopes as $scope => $prices) {
                    $average = IndexAverage::of($prices);
                    $written += $average === null ? 0 : 1;

                    PriceIndexSnapshot::query()->create([
                        'month' => $start->toDateString(), 'area_id' => $scope === 0 ? null : $scope, 'scope' => $scope,
                        'finishing_level_id' => $level, 'per_sqm' => $average[0] ?? null, 'offers' => $average[1] ?? null,
                    ]);
                }
            }

            return $written;
        });

        // The page is in the sitemap only while it has a figure.
        $this->seo->flush();

        return $written;
    }

    /**
     * Everywhere, the area, and every area it lies in.
     *
     * @param  array<int, int|null>  $parents
     * @return list<int>
     */
    private static function scopes(?int $area, array $parents): array
    {
        $scopes = [0];

        while ($area !== null && array_key_exists($area, $parents) && ! in_array($area, $scopes, true)) {
            $scopes[] = $area;
            $area = $parents[$area];
        }

        return $scopes;
    }
}
