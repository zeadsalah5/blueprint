<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Portfolio\Filament\Resources\ShowcaseProjectResource;

class CreateShowcaseProject extends CreateRecord
{
    protected static string $resource = ShowcaseProjectResource::class;
}
