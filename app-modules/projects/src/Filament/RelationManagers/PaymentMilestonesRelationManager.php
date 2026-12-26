<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\ValueObjects\Money;
use Finishing\Projects\Actions\LinkMilestone;
use Finishing\Projects\Enums\MilestoneTrigger;
use Finishing\Projects\Filament\Support\PaymentActions;
use Finishing\Projects\Filament\Support\PaymentColumns;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Support\ProjectBalance;
use Illuminate\Database\Eloquent\Builder;

class PaymentMilestonesRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'paymentMilestones';

    protected static ?string $title = 'الدفعات';

    public function table(Table $table): Table
    {
        return $table
            ->description(fn (): string => $this->balance())
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['phase', 'request.payments', 'request.proofs']))
            ->paginated(false)
            ->columns([
                ...PaymentColumns::milestone(),
                TextColumn::make('trigger')->label('ميعادها')
                    ->formatStateUsing(static fn (PaymentMilestone $record): string => $record->phase === null
                        ? $record->trigger->label()
                        : "بعد: {$record->phase->name} ({$record->phase->progress}%)"),
            ])
            ->recordActions([
                PaymentActions::issue(),
                PaymentActions::record(),
                ActionGroup::make([PaymentActions::pdf(), $this->link(), PaymentActions::cancel()]),
            ])
            ->emptyStateHeading('مفيش دفعات في العقد');
    }

    private function link(): Action
    {
        return Action::make('link')->label('ميعادها')->icon('heroicon-o-link')->color('gray')
            ->visible(static fn (PaymentMilestone $record): bool => $record->request === null && PaymentActions::mayCollect())
            ->fillForm(static fn (PaymentMilestone $record): array => ['trigger' => $record->trigger->value, 'phase' => $record->project_phase_id])
            ->schema([
                Select::make('trigger')->label('تبقى جاهزة للإصدار إمتى؟')->options(MilestoneTrigger::options())->required()->live(),
                Select::make('phase')->label('المرحلة')->options(fn (): array => $this->project()->phases()->pluck('name', 'id')->all())
                    ->visible(static fn (Get $get): bool => self::trigger($get('trigger')) === MilestoneTrigger::Phase)->required()
                    ->helperText('لو القايمة فاضية، ابدأ المشروع الأول.'),
            ])
            ->action(function (PaymentMilestone $record, array $data): void {
                $trigger = self::trigger($data['trigger']) ?? MilestoneTrigger::Manual;
                $phase = $trigger === MilestoneTrigger::Phase ? $this->project()->phases()->findOrFail((int) $data['phase']) : null;
                Refusal::guard(static fn () => app(LinkMilestone::class)->handle($record, $trigger, $phase), 'الميعاد اتحفظ');
            });
    }

    private function balance(): string
    {
        $balance = ProjectBalance::of($this->project());
        $money = static fn (int $piasters): string => Money::fromPiasters($piasters)->format();

        return "الإجمالي {$money($balance->total)} — المدفوع {$money($balance->paid)} — الباقي {$money($balance->remaining())}"
            ." — مطلوب دلوقتي {$money($balance->due)}".($balance->overdue > 0 ? " — منه متأخر {$money($balance->overdue)}" : '');
    }

    private static function trigger(mixed $value): ?MilestoneTrigger
    {
        return $value instanceof MilestoneTrigger ? $value : MilestoneTrigger::tryFrom((string) $value);
    }
}
