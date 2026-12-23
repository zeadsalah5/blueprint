<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Finishing\Catalog\Filament\Resources\MaterialResource;
use Finishing\Core\ValueObjects\Money;

class EditMaterial extends EditRecord
{
    protected static string $resource = MaterialResource::class;

    /**
     * The price arrives as a Money object, which the numeric input cannot cast.
     * It is handed over in pounds as a decimal string; the field turns it back
     * into piasters on save.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $price = $data['price'] ?? null;

        $data['price'] = $price instanceof Money ? $price->toDecimalString() : null;

        return $data;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
