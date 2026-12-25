<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources\Pages;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Identity\Actions\ChangeCustomerEmail;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Exceptions\CustomerEmailTaken;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\AssignProjectTeam;
use Finishing\Projects\Actions\ChangeProjectStatus;
use Finishing\Projects\Actions\StartProject;
use Finishing\Projects\Data\StartProjectData;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\PhaseTemplate;
use Finishing\Projects\Models\Project;
use Illuminate\Support\Facades\Auth;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    public function getTitle(): string
    {
        $project = $this->getRecord();

        return $project instanceof Project ? 'مشروع '.$project->reference : 'مشروع';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('start')->label('بدء المشروع')->icon('heroicon-o-play')
                ->visible(static fn (Project $record): bool => $record->status === ProjectStatus::Planned && self::may('assign', $record))
                ->schema([
                    ...self::team(),
                    Select::make('property_type')->label('نوع الوحدة')->options(PropertyType::options()),
                    Select::make('template')->label('قالب المراحل')->options(static fn (): array => PhaseTemplate::query()->pluck('name', 'id')->all())
                        ->placeholder('حسب نوع الوحدة'),
                    DatePicker::make('planned_start')->label('البداية المخططة')->required()->default(static fn () => now('Africa/Cairo')->toDateString()),
                    DatePicker::make('planned_end')->label('التسليم المخطط')->helperText('العميل بيشوفه.')->required()->afterOrEqual('planned_start'),
                ])
                ->action(static function (Project $record, array $data): void {
                    $type = $data['property_type'] ?? null;
                    Refusal::guard(static fn () => app(StartProject::class)->handle($record, new StartProjectData(
                        managerId: (int) $data['manager_id'],
                        supervisorId: (int) $data['supervisor_id'],
                        propertyType: $type instanceof PropertyType ? $type : PropertyType::tryFrom((string) $type),
                        plannedStart: CarbonImmutable::parse((string) $data['planned_start']),
                        plannedEnd: CarbonImmutable::parse((string) $data['planned_end']),
                        templateId: blank($data['template'] ?? null) ? null : (int) $data['template'],
                    )), 'المشروع بدأ');
                })
                ->after(fn () => $this->redirect(ProjectResource::getUrl('view', ['record' => $this->getRecord()]))),
            Action::make('team')->label('فريق المشروع')->icon('heroicon-o-users')->color('gray')
                ->visible(static fn (Project $record): bool => $record->status !== ProjectStatus::Planned && self::may('assign', $record))
                ->fillForm(static fn (Project $record): array => ['manager_id' => $record->manager_id, 'supervisor_id' => $record->supervisor_id])
                ->schema(self::team())
                ->action(static function (Project $record, array $data): void {
                    Refusal::guard(static fn () => app(AssignProjectTeam::class)->handle($record, (int) $data['manager_id'], (int) $data['supervisor_id']), 'الفريق اتغير');
                }),
            Action::make('email')->label('إيميل العميل')->icon('heroicon-o-envelope')->color('gray')
                ->visible(static fn (Project $record): bool => self::may('assign', $record))
                ->modalDescription('كود دخول البوابة بيتبعت على الإيميل ده. بعد التغيير، أي حد داخل بالإيميل القديم هيخرج. العقد الموقّع مش هيتغير.')
                ->fillForm(static fn (Project $record): array => ['email' => $record->customer->email])
                ->schema([TextInput::make('email')->label('الإيميل')->email()->maxLength(190)->required()->extraInputAttributes(['dir' => 'ltr'])])
                ->action(static function (Project $record, array $data, Action $action): void {
                    try {
                        app(ChangeCustomerEmail::class)->handle($record->customer, (string) $data['email']);
                        Notification::make()->success()->title('إيميل العميل اتحدث')->send();
                    } catch (CustomerEmailTaken) {
                        Notification::make()->danger()->title('الإيميل ده مسجّل لعميل تاني')
                            ->body('كل عميل لازم يبقى له إيميل لوحده، عشان محدش يشوف مشروع غيره.')->persistent()->send();
                        $action->halt();
                    }
                }),
            self::move('hold', 'إيقاف مؤقت', ProjectStatus::OnHold, 'gray'),
            self::move('resume', 'رجوع للشغل', ProjectStatus::Active, 'primary'),
            self::move('complete', 'تسليم المشروع', ProjectStatus::Completed, 'success'),
        ];
    }

    private static function move(string $name, string $label, ProjectStatus $to, string $color): Action
    {
        return Action::make($name)->label($label)->color($color)->requiresConfirmation()
            ->visible(static fn (Project $record): bool => $record->status->canBecome($to) && self::may('update', $record))
            ->action(static function (Project $record) use ($to): void {
                Refusal::guard(static fn () => app(ChangeProjectStatus::class)->handle($record, $to), 'حالة المشروع اتغيرت');
            });
    }

    /**
     * @return array<int, Select>
     */
    private static function team(): array
    {
        return [
            Select::make('manager_id')->label('مدير المشروع')->options(static fn (): array => self::people(StaffRole::ProjectManager))->searchable()->required(),
            Select::make('supervisor_id')->label('مشرف الموقع')->options(static fn (): array => self::people(StaffRole::SiteSupervisor))->searchable()->required(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function people(StaffRole $role): array
    {
        return User::role($role->value, 'web')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    private static function may(string $ability, Project $project): bool
    {
        return Auth::user()?->can($ability, $project) ?? false;
    }
}
