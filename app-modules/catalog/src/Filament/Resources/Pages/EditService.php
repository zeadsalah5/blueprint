<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Finishing\Catalog\Actions\UpdateService;
use Finishing\Catalog\Filament\Resources\ServiceResource;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\ValueObjects\Money;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Saving goes through the UpdateService Action.
 *
 * The form's status select offers only draft and archived: publishing is the
 * one transition this page cannot make, because only PublishService fires
 * ContentPublished and stamps `published_at`. Archiving carries no event, so
 * it is a plain attribute the Action writes with the rest of the content.
 */
class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    /**
     * The price arrives as a Money object, which the numeric input cannot cast.
     * It is handed over in pounds as a decimal string; the field turns it back
     * into piasters on save.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $price = $data['starting_price'] ?? null;

        $data['starting_price'] = $price instanceof Money ? $price->toDecimalString() : null;

        return $data;
    }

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
        if (! $record instanceof Service) {
            throw new RuntimeException('EditService received a '.$record::class.'.');
        }

        $status = $data['status'] ?? null;

        if (is_string($status) && $status !== PublishStatus::Published->value) {
            $record->status = PublishStatus::from($status);
        }

        return app(UpdateService::class)->handle($record, CreateService::toData($data));
    }
}
