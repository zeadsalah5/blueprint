<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;
use Finishing\Pricing\Filament\Resources\EstimateTemplateResource;

class EditEstimateTemplate extends EditRecord
{
    protected static string $resource = EstimateTemplateResource::class;
}
