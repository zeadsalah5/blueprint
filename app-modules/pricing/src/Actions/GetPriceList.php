<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Data\PriceListData;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Settings\PricingSettings;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Support\Collection;

/** Every price in force, as the table on /prices. */
final class GetPriceList implements Action
{
    public function __construct(
        private readonly PriceBook $prices,
        private readonly PricingSettings $settings,
    ) {}

    public function handle(string $locale): PriceListData
    {
        $levels = FinishingLevel::query()->active()->orderBy('sort')->get()->toBase();

        // A level stays inactive until its contents are written (phase 02), and
        // a price for something undescribed is not one to publish.
        $book = $this->prices->current()->filter(static fn (PriceRule $rule): bool => $rule->service !== null
            && ! $rule->service->trashed()
            && $levels->contains(static fn (FinishingLevel $level): bool => $rule->finishing_level_id === null || $rule->finishing_level_id === $level->id));
        $sections = [];

        $byRow = $book
            ->sortBy(static fn (PriceRule $rule): array => [$rule->service?->category->sort ?? 0, $rule->service->sort ?? 0, $rule->service_id])
            ->groupBy(static fn (PriceRule $rule): string => $rule->service_id.':'.$rule->unit->value);

        foreach ($byRow as $rules) {
            $first = $rules->first();
            $service = $first?->service;

            if ($first === null || $service === null) {
                continue;
            }

            $section = $service->category === null
                ? $this->name($service, $locale)
                : (string) $service->category->getTranslation('name', $locale);

            $sections[$section][] = [
                'name' => $this->name($service, $locale),
                'unit' => $first->unit->publicAbbreviation($locale),
                'cells' => array_values($levels->map(
                    static function (FinishingLevel $level) use ($book, $first): ?array {
                        $rule = PriceBook::find($book, $first->service_id, $level->id, $first->unit);

                        return $rule?->min_price === null || $rule->max_price === null
                            ? null
                            : ['min' => $rule->min_price, 'max' => $rule->max_price];
                    }
                )->all()),
            ];
        }

        return new PriceListData(
            levels: array_values($levels->map(static fn (FinishingLevel $level): string => (string) $level->getTranslation('name', $locale))->all()),
            sections: array_map(
                static fn (string $name, array $rows): array => ['name' => $name, 'rows' => $rows],
                array_keys($sections),
                array_values($sections),
            ),
            updatedOn: $book->max(static fn (PriceRule $rule) => $rule->effective_from),
            headline: $this->headline($book, $locale),
        );
    }

    /**
     * The one range that answers "what does a metre cost": a single service,
     * from its cheapest level to its dearest.
     *
     * @param  Collection<string, PriceRule>  $book
     * @return array{service: string, unit: string, min: Money, max: Money}|null
     */
    private function headline(Collection $book, string $locale): ?array
    {
        $perMetre = $book->filter(static fn (PriceRule $rule): bool => $rule->unit === PriceUnit::SquareMetre);
        $chosen = $perMetre->where('service_id', $this->settings->headline_service_id);

        if ($chosen->isEmpty()) {
            $first = $perMetre->sortBy(static fn (PriceRule $rule): int => $rule->service->sort ?? 0)->first();
            $chosen = $first === null ? $perMetre : $perMetre->where('service_id', $first->service_id);
        }

        $service = $chosen->first()?->service;

        if ($service === null) {
            return null;
        }

        return [
            'service' => $this->name($service, $locale),
            'unit' => PriceUnit::SquareMetre->publicAbbreviation($locale),
            'min' => Money::fromPiasters((int) $chosen->min(static fn (PriceRule $rule): ?int => $rule->min_price?->piasters)),
            'max' => Money::fromPiasters((int) $chosen->max(static fn (PriceRule $rule): ?int => $rule->max_price?->piasters)),
        ];
    }

    private function name(Service $service, string $locale): string
    {
        return (string) $service->getTranslation('name', $locale);
    }
}
