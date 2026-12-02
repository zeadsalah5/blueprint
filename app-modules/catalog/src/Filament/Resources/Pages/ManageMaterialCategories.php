<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Finishing\Catalog\Filament\Resources\MaterialCategoryResource;

class ManageMaterialCategories extends ManageRecords
{
    protected static string $resource = MaterialCategoryResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('قسم جديد'),
        ];
    }
}
