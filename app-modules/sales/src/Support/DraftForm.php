<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Core\ValueObjects\Money;
use Finishing\Sales\Data\QuotationItemDraft;
use Finishing\Sales\Data\QuotationOptionDraft;
use Finishing\Sales\Data\QuotationSectionDraft;
use Finishing\Sales\Models\QuotationVersion;

/** Between what the panel's form holds and what the Actions take. */
final class DraftForm
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fromVersion(QuotationVersion $version): array
    {
        $version->loadMissing('sections.items.options');
        $out = [];

        foreach ($version->sections as $section) {
            $items = [];

            foreach ($section->items as $item) {
                $options = [];

                foreach ($item->options as $option) {
                    $options[] = [
                        'material_id' => $option->material_id,
                        'name' => $option->name,
                        'unit_price' => Money::fromPiasters($option->unit_price)->toDecimalString(),
                    ];
                }

                $items[] = [
                    'service_id' => $item->service_id,
                    'finishing_level_id' => $item->finishing_level_id,
                    'name' => $item->name,
                    'unit' => $item->unit->value,
                    'quantity' => Quantity::text($item->quantity_milli, thousands: false),
                    'options' => $options,
                ];
            }

            $out[] = ['name' => $section->name, 'items' => $items];
        }

        return $out;
    }

    /**
     * @param  array<array-key, mixed>  $state
     * @return array<int, QuotationSectionDraft>
     */
    public static function toDraft(array $state, string $locale): array
    {
        $levels = FinishingLevel::query()->get()->keyBy('id');
        $sections = [];

        foreach (self::rows($state) as $section) {
            $items = [];

            foreach (self::rows($section['items'] ?? []) as $item) {
                $options = [];

                foreach (self::rows($item['options'] ?? []) as $option) {
                    $options[] = new QuotationOptionDraft(
                        name: self::text($option['name'] ?? ''),
                        unitPrice: Money::fromString(self::text($option['unit_price'] ?? '0'))->piasters,
                        materialId: self::id($option['material_id'] ?? null),
                    );
                }

                $level = self::id($item['finishing_level_id'] ?? null);
                $unit = $item['unit'] ?? '';

                $items[] = new QuotationItemDraft(
                    name: self::text($item['name'] ?? ''),
                    unit: $unit instanceof PriceUnit ? $unit : PriceUnit::from(self::text($unit)),
                    quantityMilli: Quantity::parse(self::text($item['quantity'] ?? '0')),
                    options: $options,
                    serviceId: self::id($item['service_id'] ?? null),
                    levelId: $level,
                    levelName: $level === null ? null : $levels->get($level)?->getTranslation('name', $locale),
                );
            }

            $sections[] = new QuotationSectionDraft(self::text($section['name'] ?? ''), $items);
        }

        return $sections;
    }

    /**
     * @return array<int, array<array-key, mixed>>
     */
    private static function rows(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function id(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
