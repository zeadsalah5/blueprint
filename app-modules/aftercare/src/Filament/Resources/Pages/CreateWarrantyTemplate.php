<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Aftercare\Filament\Resources\WarrantyTemplateResource;

class CreateWarrantyTemplate extends CreateRecord
{
    protected static string $resource = WarrantyTemplateResource::class;
}
