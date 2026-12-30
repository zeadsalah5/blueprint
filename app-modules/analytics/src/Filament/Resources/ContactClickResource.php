<?php

declare(strict_types=1);

namespace Finishing\Analytics\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Models\ContactClick;
use Finishing\Analytics\Support\VisitLog;
use UnitEnum;

/** Which page made somebody call or write, and what had brought them. */
class ContactClickResource extends Resource
{
    protected static ?string $model = ContactClick::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'التحليلات';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'المكالمات والواتساب';

    protected static ?string $modelLabel = 'ضغطة';

    protected static ?string $pluralModelLabel = 'المكالمات والواتساب';

    public static function canAccess(): bool
    {
        return VisitLog::isOn() && parent::canAccess();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('الوقت')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
                TextColumn::make('type')->label('النوع')->badge()
                    ->formatStateUsing(static fn (ContactType $state): string => $state->label())
                    ->color(static fn (ContactType $state): string => $state->color()),
                TextColumn::make('path')->label('من صفحة')->searchable()->wrap()->extraAttributes(['dir' => 'ltr'])
                    ->url(static fn (ContactClick $record): string => url($record->path), shouldOpenInNewTab: true),
                TextColumn::make('source')->label('الزائر جه من')->badge()
                    ->formatStateUsing(static fn (VisitSource $state): string => $state->label())
                    ->color(static fn (VisitSource $state): string => $state->color()),
                TextColumn::make('ip')->label('IP')->placeholder('—')->searchable()->copyable(),
            ])
            ->filters([
                VisitResource::periodFilter(),
                SelectFilter::make('type')->label('النوع')->options(ContactType::options()),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateHeading('لسه محدش ضغط اتصال أو واتساب');
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => Pages\ListContactClicks::route('/')];
    }
}
