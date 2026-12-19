<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Finishing\Seo\Filament\Resources\KeywordClusterResource;

class ListKeywordClusters extends ListRecords
{
    protected static string $resource = KeywordClusterResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
