<?php

declare(strict_types=1);

namespace Finishing\Analytics\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Analytics\Filament\Resources\VisitResource;

class ListVisits extends ListRecords
{
    protected static string $resource = VisitResource::class;

    /** @return list<class-string> */
    protected function getHeaderWidgets(): array
    {
        return VisitResource::getWidgets();
    }
}
