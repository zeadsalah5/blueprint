<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources;

use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\ValueObjects\Money;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** What the signed contracts have opened. Managing them is phase 10. */
class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return 'مشروع';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المشاريع المتعاقد عليها';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['customer', 'area']))
            ->columns([
                TextColumn::make('reference')->label('رقم المشروع')->searchable()->copyable()->weight('bold'),
                TextColumn::make('customer.name')->label('العميل')->searchable(),
                TextColumn::make('customer.phone')->label('الموبايل')->searchable()->copyable(),
                TextColumn::make('contract_reference')->label('العقد')->searchable(),
                TextColumn::make('area.name')->label('المنطقة')->placeholder('—'),
                TextColumn::make('value')->label('القيمة')->formatStateUsing(static fn (int $state): string => Money::fromPiasters($state)->format()),
                TextColumn::make('status')->label('الحالة')->badge()->color('gray')
                    ->formatStateUsing(static fn (ProjectStatus $state): string => $state->label()),
                TextColumn::make('created_at')->label('اتفتح')->dateTime('Y-m-d', 'Africa/Cairo')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('لسه مفيش مشاريع')
            ->emptyStateDescription('المشروع بيتفتح لوحده لما العميل يوقّع العقد.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => Pages\ListProjects::route('/')];
    }
}
