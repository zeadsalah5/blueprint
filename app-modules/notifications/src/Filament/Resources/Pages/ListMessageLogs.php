<?php

declare(strict_types=1);

namespace Finishing\Notifications\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Notifications\Filament\Resources\MessageLogResource;

class ListMessageLogs extends ListRecords
{
    protected static string $resource = MessageLogResource::class;
}
