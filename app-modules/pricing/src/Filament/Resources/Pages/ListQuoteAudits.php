<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Pricing\Filament\Resources\QuoteAuditResource;

class ListQuoteAudits extends ListRecords
{
    protected static string $resource = QuoteAuditResource::class;
}
