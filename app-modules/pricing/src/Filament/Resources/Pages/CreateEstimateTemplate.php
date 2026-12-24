<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Pricing\Filament\Resources\EstimateTemplateResource;

class CreateEstimateTemplate extends CreateRecord
{
    protected static string $resource = EstimateTemplateResource::class;
}
