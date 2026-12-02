<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Finishing\Catalog\Filament\Resources\AreaResource;
use Illuminate\Database\Eloquent\Model;

/**
 * Editing an area never changes `is_active`: switching coverage on is the
 * PublishArea Action's job, and switching it off is a decision the owner takes
 * from the list, not a side effect of fixing a name.
 */
class EditArea extends EditRecord
{
    protected static string $resource = AreaResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill(CreateArea::toData($data)->toAttributes());
        $record->save();

        return $record;
    }
}
