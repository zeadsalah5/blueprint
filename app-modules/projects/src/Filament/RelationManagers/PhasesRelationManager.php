<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Projects\Actions\PlanPhase;
use Finishing\Projects\Actions\UpdatePhase;
use Finishing\Projects\Data\PhasePlan;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\PhaseTask;
use Finishing\Projects\Models\ProjectPhase;
use Illuminate\Database\Eloquent\Builder;

class PhasesRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'phases';

    protected static ?string $title = 'المراحل';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('tasks'))
            ->columns([
                TextColumn::make('name')->label('المرحلة')->weight('bold'),
                TextColumn::make('progress')->label('النسبة')->suffix('%')->badge()
                    ->color(static fn (int $state): string => $state === 100 ? 'success' : ($state === 0 ? 'gray' : 'info')),
                TextColumn::make('tasks')->label('المهام')
                    ->state(static fn (ProjectPhase $record): string => $record->tasks->where('is_done', true)->count().' / '.$record->tasks->count()),
                TextColumn::make('planned_start')->label('مخطط من')->date('Y-m-d')->placeholder('—'),
                TextColumn::make('planned_end')->label('مخطط إلى')->date('Y-m-d')->placeholder('—'),
                TextColumn::make('started_on')->label('بدأت')->date('Y-m-d')->placeholder('—'),
                TextColumn::make('finished_on')->label('خلصت')->date('Y-m-d')->placeholder('—'),
            ])
            ->defaultSort('sort')
            ->paginated(false)
            ->headerActions([
                Action::make('add')->label('إضافة مرحلة')->visible($this->mayChange())->schema(self::fields())
                    ->action(function (array $data): void {
                        Refusal::guard(fn () => app(PlanPhase::class)->handle($this->project(), self::plan($data)), 'المرحلة اتضافت');
                    }),
            ])
            ->recordActions([
                Action::make('progress')->label('النسبة')->icon('heroicon-o-chart-bar')->visible($this->mayChange())
                    ->fillForm(static fn (ProjectPhase $record): array => ['progress' => $record->progress])
                    ->schema([TextInput::make('progress')->label('نسبة الإنجاز')->suffix('%')->integer()->minValue(0)->maxValue(100)->required()])
                    ->action(static function (ProjectPhase $record, array $data): void {
                        Refusal::guard(static fn () => app(UpdatePhase::class)->handle($record, (int) $data['progress']), 'النسبة اتحدثت');
                    }),
                Action::make('plan')->label('تعديل')->icon('heroicon-o-pencil-square')->visible($this->mayChange())
                    ->fillForm(static fn (ProjectPhase $record): array => [
                        'name' => $record->name,
                        'planned_start' => $record->planned_start,
                        'planned_end' => $record->planned_end,
                        'tasks' => $record->tasks->map(static fn (PhaseTask $task): array => ['title' => $task->title, 'is_done' => $task->is_done])->all(),
                    ])
                    ->schema(self::fields())
                    ->action(function (ProjectPhase $record, array $data): void {
                        Refusal::guard(fn () => app(PlanPhase::class)->handle($this->project(), self::plan($data), $record), 'المرحلة اتعدلت');
                    }),
            ]);
    }

    /**
     * @return array<int, Field>
     */
    private static function fields(): array
    {
        return [
            TextInput::make('name')->label('اسم المرحلة')->helperText('العميل بيشوفه.')->required()->maxLength(160),
            DatePicker::make('planned_start')->label('مخطط من'),
            DatePicker::make('planned_end')->label('مخطط إلى')->afterOrEqual('planned_start'),
            Repeater::make('tasks')->label('المهام')->helperText('داخلية، العميل مش بيشوفها.')->defaultItems(0)->columns(2)
                ->addActionLabel('إضافة مهمة')
                ->schema([
                    TextInput::make('title')->label('المهمة')->required()->maxLength(200),
                    Toggle::make('is_done')->label('خلصت')->inline(false),
                ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function plan(array $data): PhasePlan
    {
        return new PhasePlan(
            name: (string) $data['name'],
            start: blank($data['planned_start'] ?? null) ? null : CarbonImmutable::parse((string) $data['planned_start']),
            end: blank($data['planned_end'] ?? null) ? null : CarbonImmutable::parse((string) $data['planned_end']),
            tasks: array_values(array_map(
                static fn (array $task): array => ['title' => (string) $task['title'], 'is_done' => (bool) ($task['is_done'] ?? false)],
                (array) ($data['tasks'] ?? []),
            )),
        );
    }
}
