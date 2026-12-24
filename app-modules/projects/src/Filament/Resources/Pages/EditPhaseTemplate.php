<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;
use Finishing\Projects\Filament\Resources\PhaseTemplateResource;

class EditPhaseTemplate extends EditRecord
{
    protected static string $resource = PhaseTemplateResource::class;
}
