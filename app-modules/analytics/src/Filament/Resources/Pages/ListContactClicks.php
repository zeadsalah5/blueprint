<?php

declare(strict_types=1);

namespace Finishing\Analytics\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Analytics\Filament\Resources\ContactClickResource;
use Finishing\Analytics\Filament\Resources\Widgets\ContactClickStats;

class ListContactClicks extends ListRecords
{
    protected static string $resource = ContactClickResource::class;

    /** @return list<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [ContactClickStats::class];
    }
}
