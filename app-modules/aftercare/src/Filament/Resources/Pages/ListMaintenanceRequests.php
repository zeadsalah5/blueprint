<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Aftercare\Filament\Resources\MaintenanceRequestResource;

class ListMaintenanceRequests extends ListRecords
{
    protected static string $resource = MaintenanceRequestResource::class;
}
