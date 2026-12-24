<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Projects\Filament\Resources\ProjectResource;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;
}
