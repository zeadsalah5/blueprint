<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Sales\Filament\Resources\ContractResource;

class ListContracts extends ListRecords
{
    protected static string $resource = ContractResource::class;
}
