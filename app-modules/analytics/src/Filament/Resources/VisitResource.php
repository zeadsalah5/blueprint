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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Models\Visit;
use Finishing\Analytics\Support\VisitLog;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Who opened which page, and from where. */
class VisitResource extends Resource
{
    protected static ?string $model = Visit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'التحليلات';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'الزوّار';

    protected static ?string $modelLabel = 'زيارة';

    protected static ?string $pluralModelLabel = 'الزيارات';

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
                TextColumn::make('ip')->label('IP')->placeholder('—')->weight('bold')->searchable()->copyable(),
                TextColumn::make('source')->label('المصدر')->badge()
                    ->formatStateUsing(static fn (VisitSource $state): string => $state->label())
                    ->color(static fn (VisitSource $state): string => $state->color())
                    ->description(static fn (Visit $record): ?string => $record->source_name),
                TextColumn::make('is_bot')->label('النوع')->badge()
                    ->formatStateUsing(static fn (bool $state): string => $state ? 'بوت' : 'إنسان')
                    ->color(static fn (bool $state): string => $state ? 'warning' : 'success')
                    ->description(static fn (Visit $record): string => $record->is_bot
                        ? $record->agent ?? 'بوت غير معروف'
                        : ($record->agent ?? 'أخرى').' · '.$record->device),
                TextColumn::make('path')->label('الصفحة')->searchable()->wrap()->extraAttributes(['dir' => 'ltr'])
                    ->url(static fn (Visit $record): string => url($record->path), shouldOpenInNewTab: true),
                TextColumn::make('referrer_host')->label('جه من')->placeholder('—')->searchable()->toggleable(),
            ])
            ->filters([
                self::periodFilter(),
                TernaryFilter::make('is_bot')->label('النوع')->placeholder('الكل')->trueLabel('بوت')->falseLabel('إنسان'),
                SelectFilter::make('source')->label('المصدر')->options(VisitSource::options())->multiple(),
            ])
            ->groups([
                Group::make('source')->label('المصدر')
                    ->getTitleFromRecordUsing(static fn (Visit $record): string => $record->source->label()),
                Group::make('is_bot')->label('النوع')
                    ->getTitleFromRecordUsing(static fn (Visit $record): string => $record->is_bot ? 'بوت' : 'إنسان'),
                Group::make('path')->label('الصفحة'),
                Group::make('ip')->label('IP'),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateHeading('لسه مفيش زيارات متسجلة');
    }

    /** Whole days in Cairo, today being the first. */
    public static function periodFilter(): SelectFilter
    {
        return SelectFilter::make('period')->label('الفترة')->default('30')
            ->options(['1' => 'النهارده', '7' => 'آخر 7 أيام', '30' => 'آخر 30 يوم', '90' => 'آخر 90 يوم'])
            ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                ? $query->where('created_at', '>=', now('Africa/Cairo')->startOfDay()->subDays((int) $data['value'] - 1)->utc())
                : $query);
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => Pages\ListVisits::route('/')];
    }

    /** @return list<class-string> */
    public static function getWidgets(): array
    {
        return [Widgets\VisitStats::class, Widgets\ContactClickStats::class];
    }
}
