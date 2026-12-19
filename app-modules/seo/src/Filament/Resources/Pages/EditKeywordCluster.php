<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Finishing\Seo\Filament\Resources\KeywordClusterResource;

class EditKeywordCluster extends EditRecord
{
    protected static string $resource = KeywordClusterResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
