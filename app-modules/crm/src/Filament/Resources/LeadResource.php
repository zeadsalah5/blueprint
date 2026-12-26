<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action as RowAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Crm\Actions\ChangeLeadStatus;
use Finishing\Crm\Contracts\LeadEstimates;
use Finishing\Crm\Data\LeadEstimateData;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\RelationManagers\AttachmentsRelationManager;
use Finishing\Crm\Filament\RelationManagers\NotesRelationManager;
use Finishing\Crm\Filament\RelationManagers\TimelineRelationManager;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * The lead pipeline on the staff panel.
 *
 * A sales agent sees only their own leads, enforced twice on purpose: the
 * policy guards each record, and `getEloquentQuery()` narrows the list. The
 * policy alone would leave an agent scrolling a table of rows that 403 when
 * clicked — and the names and phone numbers would already be on screen in
 * the columns.
 *
 * The contact details are **read-only** here. A lead is what the person
 * actually said on the day (ADR 58), and an agent correcting a spelling would
 * be rewriting the record rather than annotating it. Corrections go in a note,
 * where they are attributed and dated.
 */
class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getModelLabel(): string
    {
        return 'طلب';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الطلبات';
    }

    /** New leads waiting on somebody, so the sidebar says what is pending. */
    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', LeadStatus::New)->count();

        return $count === 0 ? null : (string) $count;
    }

    /**
     * An agent's list is their own leads and nobody else's.
     *
     * `Builder<Model>`, not `Builder<Lead>`: that is genuinely what Filament's
     * parent hands back, and claiming otherwise would be a docblock that lies
     * about its own value. It is also why "still open" is expressed with
     * `LeadStatus::openValues()` here rather than the model's `open()` scope,
     * which a `Builder<Model>` cannot resolve.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user instanceof User
            && $user->hasRole(StaffRole::SalesAgent->value)
            && ! $user->hasAnyRole([StaffRole::SuperAdmin->value, StaffRole::Admin->value, StaffRole::SalesManager->value])
        ) {
            $query->where('assigned_to', $user->id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('ما طلبه العميل')
                ->description('كما كتبه العميل وقت الطلب. التصحيحات تُكتب كملاحظة، لا تُعدَّل هنا.')
                ->columns(2)
                ->schema([
                    TextInput::make('reference')->label('الرقم المرجعي')->disabled(),
                    TextInput::make('name')->label('الاسم')->disabled(),
                    TextInput::make('phone')->label('رقم الهاتف')->disabled()->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('whatsapp')->label('واتساب')->disabled()->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('email')->label('البريد')->disabled(),
                    TextInput::make('preferred_contact')->label('طريقة التواصل المفضّلة')->disabled()
                        ->formatStateUsing(static fn (?string $state): ?string => match ($state) {
                            'call' => (string) __('quote.methodCall'),
                            'whatsapp' => (string) __('quote.methodWhats'),
                            default => $state,
                        }),
                    Textarea::make('details')->label('التفاصيل')->disabled()->rows(4)->columnSpanFull(),
                ]),

            Section::make('المشروع')
                ->columns(3)
                ->schema([
                    TextEntry::make('services.name')->label('الخدمات المطلوبة')->badge()->placeholder('—')->columnSpanFull(),
                    TextEntry::make('area_label')->label('المنطقة')->placeholder('—')
                        ->state(static fn (?Lead $record): ?string => $record?->area->name ?? $record?->area_note),
                    TextEntry::make('property_label')->label('نوع الوحدة')->placeholder('—')
                        ->state(static fn (?Lead $record): ?string => $record?->property_type?->label() ?? $record?->property_type_note),
                    TextEntry::make('size_sqm')->label('المساحة')->suffix(' م²')->placeholder('—'),
                    TextEntry::make('finishingLevel.name')->label('مستوى التشطيب')->placeholder('—'),
                    TextEntry::make('budget_label')->label('ميزانية العميل')->placeholder('—')
                        ->state(static fn (?Lead $record): ?string => $record === null ? null : self::budget($record)),
                    TextEntry::make('start_label')->label('موعد البدء')->placeholder('—')
                        ->state(static fn (?Lead $record): ?string => $record?->start_window === null
                            ? null
                            : (app(QuoteFormSettings::class)->start_windows[$record->start_window] ?? $record->start_window)),
                ]),

            Section::make('تقدير الحاسبة')
                ->description('الأرقام كما ظهرت للعميل يومها، حتى لو الأسعار تغيّرت بعدها.')
                ->visible(static fn (?Lead $record): bool => self::estimate($record) !== null)
                ->schema([
                    TextEntry::make('estimate_total')->label('التقدير')
                        ->state(static fn (?Lead $record): ?string => self::estimate($record)?->total),
                    TextEntry::make('estimate_unit')->label('الوحدة')
                        ->state(static fn (?Lead $record): ?string => self::estimate($record)?->unit),
                    TextEntry::make('estimate_lines')->label('البنود')->listWithLineBreaks()
                        ->state(static fn (?Lead $record): array => self::estimate($record)->lines ?? []),
                ]),

            Section::make('المتابعة')
                ->columns(2)
                ->schema([
                    // Read-only: moving a lead is an Action, so the required
                    // reason and the activity-log entry cannot be bypassed by
                    // saving a form. The status action beside the row is how
                    // it moves.
                    TextInput::make('status')
                        ->label('الحالة')
                        // A TextInput hands the closure the raw attribute, not
                        // the cast enum, so this has to accept both — a
                        // LeadStatus hint alone is a 500 on the edit screen.
                        ->formatStateUsing(static fn (LeadStatus|string $state): string => ($state instanceof LeadStatus
                            ? $state
                            : LeadStatus::from($state))->label())
                        ->disabled(),

                    Select::make('assigned_to')
                        ->label('الموظف المسؤول')
                        ->relationship('assignedAgent', 'name')
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->visible(static fn (): bool => Auth::user()?->can('reassign', Lead::class) ?? false),

                    Textarea::make('lost_reason')->label('سبب الخسارة')->disabled()->rows(2)->columnSpanFull(),
                ]),

            Section::make('من أين جاء')
                ->description('يُقرأ من زيارة العميل، لا من النموذج.')
                ->columns(3)
                ->collapsed()
                ->schema([
                    TextInput::make('source')->label('النموذج')->disabled(),
                    TextInput::make('utm_source')->label('المصدر')->disabled(),
                    TextInput::make('utm_campaign')->label('الحملة')->disabled(),
                    TextInput::make('first_touch_source')->label('أول لمسة')->disabled(),
                    TextInput::make('last_touch_source')->label('آخر لمسة')->disabled(),
                    TextInput::make('landing_url')->label('صفحة الوصول')->disabled()->columnSpanFull(),
                ]),
        ]);
    }

    private static function estimate(?Lead $lead): ?LeadEstimateData
    {
        // Asked once per field, answered once per request.
        return $lead === null ? null : once(static fn (): ?LeadEstimateData => app(LeadEstimates::class)->forLead($lead->id));
    }

    private static function budget(Lead $lead): ?string
    {
        if ($lead->budget_min === null) {
            return null;
        }

        return $lead->budget_max === null
            ? 'أكثر من '.$lead->budget_min->format()
            : $lead->budget_min->format().' – '.$lead->budget_max->format();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('المرجع')->searchable()->copyable()
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('name')->label('العميل')->searchable(),
                TextColumn::make('phone')->label('الهاتف')->searchable()->copyable()
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('status')
                    ->label('الحالة')->badge()
                    ->formatStateUsing(static fn (LeadStatus $state): string => $state->label())
                    ->color(static fn (LeadStatus $state): string => $state->color()),
                TextColumn::make('services.name')->label('الخدمات')->badge()->limitList(2)->expandableLimitedList()->toggleable(),
                TextColumn::make('area.name')->label('المنطقة')->badge()->toggleable(),
                TextColumn::make('source')
                    ->label('المصدر')->toggleable()
                    ->formatStateUsing(static fn (LeadSource $state): string => $state->label()),
                TextColumn::make('assignedAgent.name')->label('المسؤول')->toggleable()
                    ->placeholder('لم يُسند'),
                TextColumn::make('created_at')->label('وصل')->since()->sortable()
                    ->tooltip(static fn (Lead $record): string => $record->created_at?->timezone('Africa/Cairo')->format('Y-m-d H:i') ?? ''),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(LeadStatus::options())->multiple(),
                SelectFilter::make('source')->label('المصدر')->options(LeadSource::options())->multiple(),
                SelectFilter::make('services')->label('الخدمة')->relationship('services', 'slug'),
                SelectFilter::make('area_id')->label('المنطقة')->relationship('area', 'slug'),
                SelectFilter::make('assigned_to')
                    ->label('المسؤول')
                    ->relationship('assignedAgent', 'name')
                    ->visible(static fn (): bool => Auth::user()?->can('reassign', Lead::class) ?? false),

                // "Still open" is the question the board is actually asked all
                // day, and it is two statuses rather than one, so a select
                // filter cannot express it.
                Filter::make('open')
                    ->label('مفتوحة فقط')
                    ->query(static fn (Builder $query): Builder => $query->whereIn('status', LeadStatus::openValues())),
            ])
            ->recordActions([
                self::statusAction(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * Moving a lead, with the reason a loss requires.
     *
     * The reason field appears only for `lost`, and the Action refuses an
     * empty one anyway — the form is one way in, not the only one.
     */
    private static function statusAction(): RowAction
    {
        return RowAction::make('changeStatus')
            ->label('تغيير الحالة')
            ->icon(Heroicon::OutlinedArrowPath)
            ->schema([
                Select::make('status')
                    ->label('الحالة الجديدة')
                    ->options(LeadStatus::options())
                    ->required()
                    ->live()
                    ->native(false),

                Textarea::make('reason')
                    ->label('سبب الخسارة')
                    ->rows(2)
                    ->required()
                    ->visible(static fn ($get): bool => $get('status') === LeadStatus::Lost->value),
            ])
            ->fillForm(static fn (Lead $record): array => ['status' => $record->status->value])
            ->action(static function (Lead $record, array $data): void {
                app(ChangeLeadStatus::class)->handle(
                    $record,
                    LeadStatus::from($data['status']),
                    $data['reason'] ?? null,
                );
            })
            ->authorize(static fn (Lead $record): bool => Auth::user()?->can('update', $record) ?? false);
    }

    /**
     * @return list<class-string>
     */
    public static function getRelations(): array
    {
        return [
            NotesRelationManager::class,
            AttachmentsRelationManager::class,
            TimelineRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'edit' => Pages\EditLead::route('/{record}/edit'),
        ];
    }
}
