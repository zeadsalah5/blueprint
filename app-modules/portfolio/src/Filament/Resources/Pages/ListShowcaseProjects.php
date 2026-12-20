<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Finishing\Portfolio\Filament\Resources\ShowcaseProjectResource;

class ListShowcaseProjects extends ListRecords
{
    protected static string $resource = ShowcaseProjectResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('مشروع جديد')];
    }
}
