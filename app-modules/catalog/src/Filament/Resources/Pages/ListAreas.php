<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Finishing\Catalog\Filament\Resources\AreaResource;

class ListAreas extends ListRecords
{
    protected static string $resource = AreaResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('منطقة جديدة'),
        ];
    }
}
