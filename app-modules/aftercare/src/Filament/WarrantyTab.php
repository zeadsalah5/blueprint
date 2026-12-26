<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Aftercare\Actions\CancelWarranty;
use Finishing\Aftercare\Actions\EditWarrantyDraft;
use Finishing\Aftercare\Actions\IssueWarranty;
use Finishing\Aftercare\Actions\PrepareWarranty;
use Finishing\Aftercare\Actions\RenderWarrantyPdf;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Filament\Support\Refusal;
use Finishing\Aftercare\Filament\Support\WarrantyFields;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\AftercareAccess;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The project's warranty: drafted at the handover, looked over and issued from here. */
class WarrantyTab extends RelationManager
{
    protected static string $relationship = 'warranties';

    protected static ?string $title = 'الضمان';

    /**
     * The project's model belongs to another module and knows nothing of this one.
     *
     * @return HasMany<Warranty, Model>
     */
    public function getRelationship(): HasMany
    {
        return $this->getOwnerRecord()->hasMany(Warranty::class, 'project_id');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Auth::user()?->can('viewAny', Warranty::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('items'))
            ->columns([
                TextColumn::make('reference')->label('الرقم')->placeholder('مسودة')->weight('bold'),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(static fn (WarrantyStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (WarrantyStatus $state): string => $state->label())
                    ->description(static fn (Warranty $record): ?string => $record->cancel_reason),
                TextColumn::make('covers')->label('البنود')->listWithLineBreaks()->wrap()
                    ->state(static fn (Warranty $record): array => $record->items->map(static fn ($item): string => $item->name.' — '
                        .($item->ends_on === null ? $item->months.' شهر' : "لحد \u{200E}".$item->ends_on->toDateString()))->all()),
                TextColumn::make('starts_on')->label('بداية الضمان')->date('Y-m-d')->placeholder('يوم التسليم'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('مفيش شهادة ضمان')
            ->emptyStateDescription('المسودة بتتجهز لوحدها مع تسليم المشروع، من قالب الضمان.')
            ->headerActions([
                Action::make('prepare')->label('تجهيز شهادة')
                    ->visible(fn (): bool => self::mayIssue() && $this->isHandedOver() && ! Warranty::query()->where('standing_for', $this->projectId())->exists())
                    ->action(function (): void {
                        Refusal::guard(fn () => app(PrepareWarranty::class)->handle($this->projectId()), 'المسودة جاهزة. راجعها قبل الإصدار');
                    }),
            ])
            ->recordActions([
                Action::make('edit')->label('مراجعة البنود')->icon('heroicon-o-pencil-square')
                    ->visible(static fn (Warranty $record): bool => $record->status === WarrantyStatus::Draft && self::mayIssue())
                    ->fillForm(static fn (Warranty $record): array => ['items' => $record->items->map->only(['name', 'months'])->all(), 'terms' => $record->terms])
                    ->schema(WarrantyFields::make())
                    ->action(static function (Warranty $record, array $data): void {
                        Refusal::guard(static fn () => app(EditWarrantyDraft::class)->handle($record, WarrantyFields::items($data), $data['terms'] ?? null), 'المسودة اتحفظت');
                    }),
                Action::make('issue')->label('إصدار')->icon('heroicon-o-shield-check')->color('success')->requiresConfirmation()
                    ->visible(static fn (Warranty $record): bool => $record->status === WarrantyStatus::Draft && self::mayIssue())
                    ->modalHeading('إصدار شهادة الضمان')
                    ->modalDescription(static fn (): string => 'بعد الإصدار مش هتتعدل. '
                        .(AftercareAccess::isOpen() ? 'هتظهر للعميل في البوابة وهيوصله إيميل.' : 'الضمان مقفول عن العملاء، فمش هيوصله حاجة. نزّل الـ PDF وابعته بنفسك.'))
                    ->action(static function (Warranty $record): void {
                        Refusal::guard(static fn () => app(IssueWarranty::class)->handle($record, (int) Auth::id()), 'الشهادة صدرت');
                    }),
                Action::make('pdf')->label('PDF')->icon('heroicon-o-arrow-down-tray')->color('gray')
                    ->action(static function (Warranty $record): StreamedResponse {
                        $pdf = app(RenderWarrantyPdf::class)->handle($record);

                        return response()->streamDownload(static function () use ($pdf): void {
                            echo $pdf;
                        }, RenderWarrantyPdf::fileName($record), ['Content-Type' => 'application/pdf']);
                    }),
                Action::make('cancel')->label('إلغاء')->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(static fn (Warranty $record): bool => $record->isStanding() && self::mayIssue())
                    ->modalDescription('صفحة التحقق هتقول إن الشهادة ملغية. بعدها تقدر تجهز واحدة جديدة بنفس البنود وتعدلها.')
                    ->schema([Textarea::make('reason')->label('سبب الإلغاء')->helperText('داخلي، العميل مش بيشوفه.')->required()->maxLength(490)->rows(3)])
                    ->action(static function (Warranty $record, array $data): void {
                        Refusal::guard(static fn () => app(CancelWarranty::class)->handle($record, (string) $data['reason'], (int) Auth::id()), 'الشهادة اتلغت');
                    }),
            ]);
    }

    private function projectId(): int
    {
        return (int) $this->getOwnerRecord()->getKey();
    }

    private function isHandedOver(): bool
    {
        return app(ProjectDirectory::class)->find($this->projectId())?->handedOverOn !== null;
    }

    private static function mayIssue(): bool
    {
        return Auth::user()?->can('issue', Warranty::class) ?? false;
    }
}
