<?php

declare(strict_types=1);

namespace Finishing\Analytics\Actions;

use Carbon\CarbonImmutable;
use Finishing\Analytics\Data\VisitSummary;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Models\ContactClick;
use Finishing\Analytics\Models\Visit;
use Finishing\Core\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class SummariseVisits implements Action
{
    private const int DAYS = 7;

    /** One column a day, oldest first. */
    private const array COLUMNS = ['day_0', 'day_1', 'day_2', 'day_3', 'day_4', 'day_5', 'day_6'];

    public function handle(): VisitSummary
    {
        $days = $this->days();
        [$week, $today] = [$days[0], $days[self::DAYS - 1]];

        /** @var object{bots: int|string|null, addresses: int|string} $now */
        $now = Visit::query()->toBase()->where('created_at', '>=', $today)
            ->selectRaw('sum(is_bot) as bots, count(distinct ip) as addresses')->first();

        $sources = Visit::query()->toBase()->where('created_at', '>=', $week)
            ->groupBy('source', 'is_bot')->selectRaw('source, is_bot, count(*) as total')->get();

        $adClicks = ContactClick::query()->toBase()->where('created_at', '>=', $week)
            ->where('source', VisitSource::Ads->value)->groupBy('type')->selectRaw('type, count(*) as total')->pluck('total', 'type');

        $clicks = [];
        foreach (ContactType::cases() as $type) {
            $clicks[$type->value] = $this->perDay(ContactClick::query()->where('type', $type), $days);
        }

        return new VisitSummary(
            daily: $this->perDay(Visit::query(), $days),
            botsToday: (int) $now->bots,
            addressesToday: (int) $now->addresses,
            people: $sources->where('is_bot', 0)->mapWithKeys(static fn (object $row): array => [(string) $row->source => (int) $row->total])->all(),
            aiCrawls: (int) $sources->where('source', VisitSource::AiCrawler->value)->sum('total'),
            clicks: $clicks,
            adClicks: $adClicks->map(static fn (mixed $total): int => (int) $total)->all(),
        );
    }

    /** @return list<CarbonImmutable> midnight in Cairo, oldest first */
    private function days(): array
    {
        $today = CarbonImmutable::now('Africa/Cairo')->startOfDay();

        return array_map(static fn (int $back): CarbonImmutable => $today->subDays($back)->startOfDay()->utc(), range(self::DAYS - 1, 0));
    }

    /**
     * One query. The database keeps UTC and may know no time zones, so each
     * day is a pair of instants instead of a date it works out itself.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<CarbonImmutable>  $days
     * @return list<int>
     */
    private function perDay(Builder $query, array $days): array
    {
        $base = $query->toBase()->where('created_at', '>=', $days[0]);

        foreach (self::COLUMNS as $index => $column) {
            $base->selectRaw('sum(case when created_at >= ? and created_at < ? then 1 else 0 end) as '.$column, [
                $days[$index], $days[$index + 1] ?? $days[$index]->addDays(2),
            ]);
        }

        $row = (array) $base->first();

        return array_map(static fn (string $column): int => (int) ($row[$column] ?? 0), self::COLUMNS);
    }
}
