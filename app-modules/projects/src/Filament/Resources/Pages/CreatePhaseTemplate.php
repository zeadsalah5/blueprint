<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Projects\Filament\Resources\PhaseTemplateResource;

class CreatePhaseTemplate extends CreateRecord
{
    protected static string $resource = PhaseTemplateResource::class;
}
