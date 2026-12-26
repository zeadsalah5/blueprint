<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Finishing\Aftercare\Filament\Resources\WarrantyTemplateResource;

class ListWarrantyTemplates extends ListRecords
{
    protected static string $resource = WarrantyTemplateResource::class;

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
