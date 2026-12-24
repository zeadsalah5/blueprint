<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Finishing\Pricing\Filament\Resources\EstimateTemplateResource;

class ListEstimateTemplates extends ListRecords
{
    protected static string $resource = EstimateTemplateResource::class;

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
