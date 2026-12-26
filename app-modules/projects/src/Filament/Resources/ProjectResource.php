<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources;

use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Filament\ProjectTabs;
use Finishing\Projects\Filament\RelationManagers;
use Finishing\Projects\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** Opened by signed contracts, then started, followed and handed over from here. */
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

    /** A project manager's list, and the pages behind it, hold their own projects only. */
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery();

        return $user instanceof User
            ? $query->whereIn('id', Project::query()->visibleTo($user)->select('id'))
            : $query->whereRaw('1 = 0');
    }

    public static function infolist(Schema $schema): Schema
    {
        $money = static fn (int $state): string => Money::fromPiasters($state)->format();

        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextEntry::make('status')->label('الحالة')->badge()
                    ->color(static fn (ProjectStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (ProjectStatus $state): string => $state->label()),
                TextEntry::make('progress')->label('الإنجاز')->state(static fn (Project $record): string => $record->progress().'%'),
                TextEntry::make('property_type')->label('نوع الوحدة')->placeholder('—')
                    ->formatStateUsing(static fn (PropertyType $state): string => $state->label()),
                TextEntry::make('customer.name')->label('العميل'),
                TextEntry::make('customer.phone')->label('الموبايل')->copyable(),
                TextEntry::make('customer.email')->label('إيميل دخول البوابة')->placeholder('مفيش إيميل، فالعميل مش هيقدر يدخل البوابة'),
                TextEntry::make('manager.name')->label('مدير المشروع')->placeholder('—'),
                TextEntry::make('supervisor.name')->label('مشرف الموقع')->placeholder('—'),
                TextEntry::make('area.name')->label('المنطقة')->placeholder('—'),
                TextEntry::make('value')->label('قيمة العقد')->formatStateUsing($money),
                TextEntry::make('extras')->label('شغل زيادة العميل وافق عليه')->formatStateUsing($money)
                    ->state(static fn (Project $record): int => (int) $record->changeOrders()
                        ->whereIn('status', [ChangeOrderStatus::Approved, ChangeOrderStatus::Executed])->sum('amount')),
                TextEntry::make('planned_end')->label('التسليم المخطط')->date('Y-m-d')->placeholder('—'),
            ]),
        ]);
    }

    /**
     * @return array<int, class-string<RelationManager>>
     */
    public static function getRelations(): array
    {
        return [
            RelationManagers\PhasesRelationManager::class,
            RelationManagers\ReportsRelationManager::class,
            RelationManagers\PhotosRelationManager::class,
            RelationManagers\ChangeOrdersRelationManager::class,
            RelationManagers\PaymentMilestonesRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
            RelationManagers\MessagesRelationManager::class,
            RelationManagers\IssuesRelationManager::class,
            RelationManagers\MaterialsRelationManager::class,
            RelationManagers\CheckInsRelationManager::class,
            ...app(ProjectTabs::class)->all(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['customer', 'area', 'manager', 'phases'])
                ->withCount([
                    'issues as open_issues' => static fn (Builder $issues) => $issues->whereNull('resolved_at'),
                    'messages as unread_messages' => static fn (Builder $messages) => $messages->whereNull('read_at')->whereNotNull('customer_id'),
                ]))
            ->columns([
                TextColumn::make('reference')->label('رقم المشروع')->searchable()->copyable()->weight('bold'),
                TextColumn::make('customer.name')->label('العميل')->searchable(),
                TextColumn::make('customer.phone')->label('الموبايل')->searchable()->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('contract_reference')->label('العقد')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('manager.name')->label('مدير المشروع')->placeholder('—'),
                TextColumn::make('progress')->label('الإنجاز')->state(static fn (Project $record): string => $record->progress().'%'),
                TextColumn::make('open_issues')->label('مشاكل مفتوحة')->badge()->color(static fn (int $state): string => $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('unread_messages')->label('رسائل جديدة')->badge()->color(static fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('area.name')->label('المنطقة')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('value')->label('القيمة')->formatStateUsing(static fn (int $state): string => Money::fromPiasters($state)->format()),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(static fn (ProjectStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (ProjectStatus $state): string => $state->label()),
                TextColumn::make('created_at')->label('اتفتح')->dateTime('Y-m-d', 'Africa/Cairo')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(ProjectStatus::options())])
            ->recordActions([ViewAction::make()])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('لسه مفيش مشاريع')
            ->emptyStateDescription('المشروع بيتفتح لوحده لما العميل يوقّع العقد.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'view' => Pages\ViewProject::route('/{record}'),
        ];
    }
}
