<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action as RowAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Models\Area;
use Finishing\Crm\Actions\ReleaseSiteVisit;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The engineers' calendar: when each is free to attend a site visit.
 *
 * Coordinators create the windows here and book one from a lead, rather than
 * typing a date onto the lead. A free-text date on a lead cannot answer "is
 * this engineer already somewhere else at 10am on Thursday", which is the only
 * question a calendar exists to answer.
 */
class EngineerSlotResource extends Resource
{
    protected static ?string $model = EngineerSlot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'موعد معاينة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مواعيد المعاينة';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الموعد')->schema([
                Select::make('user_id')
                    ->label('المهندس')
                    ->options(fn (): array => User::query()
                        ->role([StaffRole::SiteSupervisor->value, StaffRole::Admin->value])
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                // Typed in Cairo time, stored UTC. Without this the picker
                // takes 10:00 as UTC and the customer is told 12:00.
                DateTimePicker::make('starts_at')
                    ->label('من')
                    ->timezone('Africa/Cairo')
                    ->seconds(false)
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label('إلى')
                    ->timezone('Africa/Cairo')
                    ->seconds(false)
                    ->required()
                    // A window that ends before it starts is not a typo the
                    // calendar can absorb: it would sort wrongly and show as
                    // free forever.
                    ->after('starts_at'),
                Select::make('area_id')
                    ->label('المنطقة')
                    ->options(fn (): array => Area::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->placeholder('كل المناطق')
                    ->helperText('اتركها فاضية لو المهندس متاح في أي منطقة.'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('engineer.name')->label('المهندس')->searchable()->sortable(),
                TextColumn::make('starts_at')
                    ->label('من')
                    ->dateTime('j M Y — g:i a')
                    ->timezone('Africa/Cairo')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('إلى')
                    ->dateTime('g:i a')
                    ->timezone('Africa/Cairo'),
                TextColumn::make('area.name')->label('المنطقة')->placeholder('كل المناطق'),
                IconColumn::make('lead_id')
                    ->label('محجوز')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::OutlinedMinusCircle),
                TextColumn::make('lead.reference')
                    ->label('الطلب')
                    ->placeholder('—')
                    ->url(fn (EngineerSlot $record): ?string => $record->lead_id === null
                        ? null
                        : LeadResource::getUrl('edit', ['record' => $record->lead_id])),
            ])
            ->defaultSort('starts_at')
            ->filters([
                SelectFilter::make('user_id')
                    ->label('المهندس')
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                Filter::make('free')
                    ->label('المتاح فقط')
                    ->query(fn (Builder $query): Builder => $query->whereNull('lead_id')),
                Filter::make('upcoming')
                    ->label('القادم')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('starts_at', '>=', now('Africa/Cairo')->startOfDay()->utc())),
            ])
            ->recordActions([
                EditAction::make(),
                RowAction::make('release')
                    ->label('إلغاء الحجز')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('الموعد هيرجع متاح، والطلب هيرجع لحالة «مؤهل». العميل مش بيتبلّغ تلقائيًا — كلّمه.')
                    ->authorize('release')
                    ->visible(fn (EngineerSlot $record): bool => $record->isBooked())
                    ->action(function (EngineerSlot $record): void {
                        app(ReleaseSiteVisit::class)->handle($record);
                    }),
                DeleteAction::make()
                    // A booked slot is somebody's appointment; cancel it first
                    // so the lead is put back and the customer can be told.
                    ->visible(fn (EngineerSlot $record): bool => ! $record->isBooked()),
            ])
            ->headerActions([CreateAction::make()])
            ->emptyStateHeading('مفيش مواعيد متسجلة');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => Pages\ListEngineerSlots::route('/')];
    }

    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['engineer', 'area', 'lead']);
    }
}
