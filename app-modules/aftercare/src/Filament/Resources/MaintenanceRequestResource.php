<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources;

use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\CoverageBasis;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\Urgency;
use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** What customers asked to have fixed after the handover. */
class MaintenanceRequestResource extends Resource
{
    protected static ?string $model = MaintenanceRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 7;

    public static function getModelLabel(): string
    {
        return 'طلب صيانة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'طلبات الصيانة';
    }

    /** Requests on the projects this person may open, and no others. */
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery();

        return $user instanceof User
            ? $query->whereIn('project_id', app(ProjectDirectory::class)->idsSeenBy($user))
            : $query->whereRaw('1 = 0');
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = static::getEloquentQuery()->whereIn('status', MaintenanceStatus::waitingForOffice())->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'محتاجة سعر أو ميعاد';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(3)->schema([
                TextEntry::make('status')->label('الحالة')->badge()
                    ->color(static fn (MaintenanceStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (MaintenanceStatus $state): string => $state->label()),
                TextEntry::make('coverage')->label('الضمان')->badge()
                    ->color(static fn (Coverage $state): string => $state->color())
                    ->formatStateUsing(static fn (Coverage $state): string => $state->label()),
                TextEntry::make('coverage_basis')->label('السبب')
                    ->formatStateUsing(static fn (CoverageBasis $state, MaintenanceRequest $record): string => $state->label()
                        .($record->coverage_reason === null ? '' : ': '.$record->coverage_reason)),
                TextEntry::make('customer.name')->label('العميل'),
                TextEntry::make('customer.phone')->label('الموبايل')->copyable(),
                TextEntry::make('project_reference')->label('المشروع'),
                TextEntry::make('category')->label('البند'),
                TextEntry::make('urgency')->label('الاستعجال')->badge()
                    ->color(static fn (Urgency $state): string => $state->color())
                    ->formatStateUsing(static fn (Urgency $state): string => $state->label()),
                TextEntry::make('created_at')->label('اتبعت')->dateTime('Y-m-d H:i', 'Africa/Cairo'),
                TextEntry::make('price')->label('السعر')->placeholder('—')
                    ->formatStateUsing(static fn (int $state): string => Money::fromPiasters($state)->format()),
                TextEntry::make('answered_at')->label('رد العميل')->dateTime('Y-m-d H:i', 'Africa/Cairo')->placeholder('—'),
                TextEntry::make('decline_reason')->label('سبب الرفض')->placeholder('—'),
                TextEntry::make('cancel_reason')->label('سبب الإلغاء')->visible(static fn (MaintenanceRequest $record): bool => $record->cancel_reason !== null),
                TextEntry::make('description')->label('المشكلة')->columnSpanFull()
                    ->formatStateUsing(static fn (string $state): HtmlString => new HtmlString(nl2br(e($state)))),
                View::make('filament.maintenance-photos')->columnSpanFull()
                    ->viewData(['of' => 'request'])->visible(static fn (MaintenanceRequest $record): bool => $record->photos->isNotEmpty()),
            ]),
            RepeatableEntry::make('visits')->label('الزيارات')->columns(3)
                ->visible(static fn (MaintenanceRequest $record): bool => $record->visits->isNotEmpty())
                ->schema([
                    TextEntry::make('status')->label('الزيارة')->badge()
                        ->formatStateUsing(static fn (VisitStatus $state, MaintenanceVisit $record): string => $state->label()
                            .($record->is_solved === false ? '، والمشكلة لسه موجودة' : '')),
                    TextEntry::make('starts_at')->label('الميعاد')
                        ->state(static fn (MaintenanceVisit $record): string => $record->starts_at->copy()->timezone('Africa/Cairo')->format('Y-m-d H:i')
                            .' – '.$record->ends_at->copy()->timezone('Africa/Cairo')->format('H:i')),
                    TextEntry::make('supervisor.name')->label('المشرف'),
                    TextEntry::make('instructions')->label('تعليمات للمشرف')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('note')->label('اللي اتعمل')->placeholder('—')->columnSpanFull(),
                    View::make('filament.maintenance-photos')->columnSpanFull()
                        ->viewData(['of' => 'visit'])->visible(static fn (MaintenanceVisit $record): bool => $record->photos->isNotEmpty()),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['customer', 'visit']))
            ->columns([
                TextColumn::make('reference')->label('الرقم')->searchable()->weight('bold'),
                TextColumn::make('customer.name')->label('العميل')->searchable()->description(static fn (MaintenanceRequest $record): string => $record->project_reference),
                TextColumn::make('category')->label('البند')->wrap(),
                TextColumn::make('urgency')->label('الاستعجال')->badge()
                    ->color(static fn (Urgency $state): string => $state->color())
                    ->formatStateUsing(static fn (Urgency $state): string => $state->label()),
                TextColumn::make('coverage')->label('الضمان')->badge()
                    ->color(static fn (Coverage $state): string => $state->color())
                    ->formatStateUsing(static fn (Coverage $state): string => $state->label()),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(static fn (MaintenanceStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (MaintenanceStatus $state): string => $state->label()),
                TextColumn::make('visit.starts_at')->label('الزيارة')->dateTime('Y-m-d H:i', 'Africa/Cairo')->placeholder('—'),
                TextColumn::make('created_at')->label('اتبعت')->dateTime('Y-m-d', 'Africa/Cairo')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(MaintenanceStatus::options())])
            ->recordActions([ViewAction::make()])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('مفيش طلبات صيانة')
            ->emptyStateDescription('العميل بيفتح الطلب من البوابة بعد التسليم.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaintenanceRequests::route('/'),
            'view' => Pages\ViewMaintenanceRequest::route('/{record}'),
        ];
    }
}
