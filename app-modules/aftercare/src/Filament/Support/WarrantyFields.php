<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Support;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** What a certificate says, the same in a template and in one project's draft. */
final class WarrantyFields
{
    /**
     * @return array<int, Repeater|Textarea>
     */
    public static function make(): array
    {
        return [
            Repeater::make('items')->label('البنود')->minItems(1)->required()->reorderable()->columns(3)
                ->addActionLabel('إضافة بند')
                ->schema([
                    TextInput::make('name')->label('البند')->required()->maxLength(160)->columnSpan(2),
                    TextInput::make('months')->label('المدة')->suffix('شهر')->integer()->minValue(1)->maxValue(600)->required(),
                ]),
            Textarea::make('terms')->label('الشروط والاستثناءات')->rows(5)->maxLength(5000)
                ->helperText('بتتطبع على الشهادة زي ما هي. راجعها مع المحامي.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{name: string, months: int}>
     */
    public static function items(array $data): array
    {
        return array_values(array_map(static fn (array $item): array => ['name' => trim((string) $item['name']), 'months' => (int) $item['months']], (array) $data['items']));
    }
}
