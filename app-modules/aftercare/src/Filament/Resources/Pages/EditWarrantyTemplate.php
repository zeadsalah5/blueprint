<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;
use Finishing\Aftercare\Filament\Resources\WarrantyTemplateResource;

class EditWarrantyTemplate extends EditRecord
{
    protected static string $resource = WarrantyTemplateResource::class;
}
