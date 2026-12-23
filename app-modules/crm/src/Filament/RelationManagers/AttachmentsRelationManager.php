<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\Contracts\FileScanResult;
use Finishing\Crm\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The files the customer sent, as downloads only.
 *
 * They are strangers' files on a private disk, so nothing is opened inside the
 * panel, and the table says when a file was never scanned.
 */
class AttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    protected static ?string $title = 'ملفات العميل';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Auth::user()?->can('view', $ownerRecord) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('collection_name', Lead::ATTACHMENTS))
            ->columns([
                TextColumn::make('name')->label('الملف')->wrap(),
                TextColumn::make('size')->label('الحجم')
                    ->formatStateUsing(static fn (int $state): string => Number::fileSize($state)),
                TextColumn::make('scan')
                    ->label('الفحص')
                    ->badge()
                    ->state(static fn (Media $record): string => $record->getCustomProperty('scan') === FileScanResult::Clean->value
                        ? 'سليم'
                        : 'لم يُفحص من الفيروسات')
                    ->color(static fn (Media $record): string => $record->getCustomProperty('scan') === FileScanResult::Clean->value
                        ? 'success'
                        : 'warning'),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('تنزيل')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->authorize(fn (): bool => Auth::user()?->can('view', $this->getOwnerRecord()) ?? false)
                    ->action(static fn (Media $record): BinaryFileResponse => response()->download($record->getPath(), $record->name)),
            ])
            ->emptyStateHeading('العميل لم يرسل ملفات');
    }
}
