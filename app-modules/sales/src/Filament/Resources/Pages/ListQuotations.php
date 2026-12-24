<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Sales\Filament\Resources\QuotationResource;

class ListQuotations extends ListRecords
{
    protected static string $resource = QuotationResource::class;
}
