<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Finishing\Projects\Filament\Resources\PhaseTemplateResource;

class ListPhaseTemplates extends ListRecords
{
    protected static string $resource = PhaseTemplateResource::class;

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
