<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources\Pages;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Finishing\Aftercare\Actions\CancelMaintenanceRequest;
use Finishing\Aftercare\Actions\ChangeCoverage;
use Finishing\Aftercare\Actions\CompleteVisit;
use Finishing\Aftercare\Actions\PriceMaintenance;
use Finishing\Aftercare\Actions\ScheduleVisit;
use Finishing\Aftercare\Data\VisitPlan;
use Finishing\Aftercare\Data\VisitReport;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Filament\Resources\MaintenanceRequestResource;
use Finishing\Aftercare\Filament\Support\Refusal;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

class ViewMaintenanceRequest extends ViewRecord
{
    protected static string $resource = MaintenanceRequestResource::class;

    public function getTitle(): string
    {
        $request = $this->getRecord();

        return $request instanceof MaintenanceRequest ? 'طلب صيانة '.$request->reference : 'طلب صيانة';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('price')->icon('heroicon-o-banknotes')
                ->label(static fn (MaintenanceRequest $record): string => $record->price === null ? 'تحديد السعر' : 'تغيير السعر')
                ->visible(static fn (MaintenanceRequest $record): bool => $record->coverage === Coverage::Paid && $record->status->canBePriced() && self::may($record))
                ->modalDescription('العميل هيوافق أو يرفض من البوابة. الزيارة بتتحدد بعد الموافقة.')
                ->schema([
                    TextInput::make('amount')->label('السعر شامل الضريبة')->suffix('جنيه')->regex('/^(?!0+(\.0{1,2})?$)\d{1,9}(\.\d{1,2})?$/')->required(),
                ])
                ->action(static function (MaintenanceRequest $record, array $data): void {
                    Refusal::guard(static fn () => app(PriceMaintenance::class)->handle($record, Money::fromString((string) $data['amount'])->piasters, (int) Auth::id()), 'السعر اتبعت للعميل');
                }),
            Action::make('schedule')->icon('heroicon-o-calendar')
                ->label(static fn (MaintenanceRequest $record): string => $record->visit === null ? 'تحديد زيارة' : 'تغيير الميعاد')
                ->visible(static fn (MaintenanceRequest $record): bool => in_array($record->status, [MaintenanceStatus::Ready, MaintenanceStatus::Scheduled], true) && self::may($record))
                ->fillForm(static fn (MaintenanceRequest $record): array => [
                    'supervisor_id' => $record->visit->supervisor_id ?? app(ProjectDirectory::class)->find($record->project_id)?->supervisorId,
                    'starts_at' => $record->visit?->starts_at,
                    'hours' => $record->visit === null ? 2 : max(1, (int) $record->visit->starts_at->diffInHours($record->visit->ends_at)),
                    'instructions' => $record->visit?->instructions,
                ])
                ->schema([
                    Select::make('supervisor_id')->label('المشرف')->options(static fn (): array => self::supervisors())->searchable()->required(),
                    DateTimePicker::make('starts_at')->label('الميعاد')->timezone('Africa/Cairo')->seconds(false)->required(),
                    Select::make('hours')->label('المشرف يوصل خلال')->options([1 => 'ساعة', 2 => 'ساعتين', 3 => '3 ساعات', 4 => '4 ساعات'])->required(),
                    Textarea::make('instructions')->label('العنوان وأي تعليمات للمشرف')->helperText('العميل مش بيشوفها.')->rows(3)->maxLength(490),
                ])
                ->action(static function (MaintenanceRequest $record, array $data): void {
                    // The picker hands the time over in UTC.
                    $start = CarbonImmutable::parse((string) $data['starts_at'], 'UTC');
                    Refusal::guard(static fn () => app(ScheduleVisit::class)->handle($record, new VisitPlan(
                        supervisorId: (int) $data['supervisor_id'],
                        startsAt: $start,
                        endsAt: $start->addHours((int) $data['hours']),
                        instructions: $data['instructions'] ?? null,
                    )), 'الزيارة اتحددت');
                }),
            Action::make('complete')->label('قفل الزيارة')->icon('heroicon-o-check')->color('success')
                ->visible(static fn (MaintenanceRequest $record): bool => $record->visit !== null && self::may($record))
                ->modalDescription('المشرف بيقفلها من موبايله. استخدم ده لو ماقدرش.')
                ->schema([
                    Textarea::make('note')->label('اللي اتعمل')->helperText('العميل بيقراه.')->required()->rows(3)->maxLength(2000),
                    Radio::make('solved')->label('المشكلة اتحلت؟')->options(['yes' => 'أيوه', 'no' => 'لأ، محتاجة زيارة تانية'])->required(),
                    FileUpload::make('pictures')->label('صور')->multiple()->maxFiles(6)->maxSize(10_240)->storeFiles(false)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                ])
                ->action(static function (MaintenanceRequest $record, array $data): void {
                    $visit = $record->visit;
                    $user = Auth::user();

                    if ($visit === null || ! $user instanceof User) {
                        return;
                    }

                    Refusal::guard(static fn () => app(CompleteVisit::class)->handle($visit, $user, new VisitReport(
                        note: (string) $data['note'],
                        isSolved: $data['solved'] === 'yes',
                        completedAt: CarbonImmutable::now(),
                        pictures: array_values(array_map(static fn (UploadedFile $file): string => (string) $file->getRealPath(), $data['pictures'] ?? [])),
                    )), 'الزيارة اتقفلت');
                }),
            Action::make('coverage')->icon('heroicon-o-shield-check')->color('gray')
                ->label(static fn (MaintenanceRequest $record): string => $record->coverage === Coverage::Covered ? 'خليه بفلوس' : 'خليه داخل الضمان')
                ->visible(static fn (MaintenanceRequest $record): bool => $record->status->isOpen()
                    && ! ($record->coverage === Coverage::Covered && $record->visit !== null) && self::may($record))
                ->modalDescription(static fn (MaintenanceRequest $record): string => $record->coverage === Coverage::Covered
                    ? 'هيحتاج سعر، والعميل لازم يوافق عليه قبل أي زيارة.' : 'أي سعر مكتوب هيتشال، والعميل مش هيدفع.')
                ->schema([Textarea::make('reason')->label('السبب')->helperText('العميل بيقراه.')->required()->rows(3)->maxLength(490)])
                ->action(static function (MaintenanceRequest $record, array $data): void {
                    $to = $record->coverage === Coverage::Covered ? Coverage::Paid : Coverage::Covered;
                    Refusal::guard(static fn () => app(ChangeCoverage::class)->handle($record, $to, (string) $data['reason']), 'القرار اتغير');
                }),
            Action::make('cancel')->label('إلغاء الطلب')->icon('heroicon-o-x-mark')->color('danger')
                ->visible(static fn (MaintenanceRequest $record): bool => $record->status->isOpen() && self::may($record))
                ->schema([Textarea::make('reason')->label('السبب')->helperText('العميل بيقراه.')->required()->rows(3)->maxLength(490)])
                ->action(static function (MaintenanceRequest $record, array $data): void {
                    $user = Auth::user();

                    if ($user instanceof User) {
                        Refusal::guard(static fn () => app(CancelMaintenanceRequest::class)->handle($record, $user, (string) $data['reason']), 'الطلب اتلغى');
                    }
                }),
        ];
    }

    private static function may(MaintenanceRequest $request): bool
    {
        return Auth::user()?->can('manage', $request) ?? false;
    }

    /**
     * @return array<int, string>
     */
    private static function supervisors(): array
    {
        return User::role(array_map(static fn (StaffRole $role): string => $role->value, StaffRole::fieldPanel()), 'web')
            ->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }
}
