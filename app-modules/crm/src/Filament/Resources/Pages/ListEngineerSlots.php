<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Crm\Filament\Resources\EngineerSlotResource;

class ListEngineerSlots extends ListRecords
{
    protected static string $resource = EngineerSlotResource::class;
}
