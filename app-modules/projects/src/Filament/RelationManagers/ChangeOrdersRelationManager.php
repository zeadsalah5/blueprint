<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\ValueObjects\Money;
use Finishing\Projects\Actions\ExecuteChangeOrder;
use Finishing\Projects\Actions\ProposeChangeOrder;
use Finishing\Projects\Actions\WithdrawChangeOrder;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\ChangeOrder;
use Illuminate\Support\Facades\Auth;

class ChangeOrdersRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'changeOrders';

    protected static ?string $title = 'أوامر التغيير';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('الرقم')->copyable()->weight('bold'),
                TextColumn::make('title')->label('الشغل')->wrap()->description(static fn (ChangeOrder $record): string => $record->description),
                TextColumn::make('amount')->label('المبلغ')->formatStateUsing(static fn (int $state): string => Money::fromPiasters($state)->format()),
                TextColumn::make('extra_days')->label('أيام زيادة'),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(static fn (ChangeOrderStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (ChangeOrderStatus $state): string => $state->label())
                    ->description(static fn (ChangeOrder $record): ?string => $record->rejection_reason),
                TextColumn::make('answered_at')->label('رد العميل')->dateTime('Y-m-d H:i', 'Africa/Cairo')->placeholder('—')
                    ->description(static fn (ChangeOrder $record): ?string => $record->answer_ip),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                Action::make('propose')->label('اقتراح شغل زيادة')->visible($this->mayChange())
                    ->modalDescription('بعد الإرسال مش هيتعدل. لو فيه غلطة، اسحبه واعمل واحد جديد.')
                    ->schema([
                        TextInput::make('title')->label('عنوان الشغل')->required()->maxLength(160),
                        Textarea::make('description')->label('الوصف اللي هيقراه العميل')->required()->rows(4)->maxLength(3000),
                        TextInput::make('amount')->label('المبلغ شامل الضريبة')->suffix('جنيه')
                            ->regex('/^(?!0+(\.0{1,2})?$)\d{1,9}(\.\d{1,2})?$/')->required()
                            ->helperText('ده بالظبط اللي هيتضاف على إجمالي العقد.'),
                        TextInput::make('extra_days')->label('أيام زيادة على ميعاد التسليم')->integer()->minValue(0)->maxValue(365)->default(0)->required(),
                    ])
                    ->action(function (array $data): void {
                        Refusal::guard(fn () => app(ProposeChangeOrder::class)->handle(
                            $this->project(), (string) $data['title'], (string) $data['description'],
                            Money::fromString((string) $data['amount'])->piasters, (int) $data['extra_days'], (int) Auth::id(),
                        ), 'اتبعت للعميل ومستني موافقته');
                    }),
            ])
            ->recordActions([
                Action::make('execute')->label('اتنفذ')->icon('heroicon-o-check')->color('success')->requiresConfirmation()
                    ->visible(fn (ChangeOrder $record): bool => $record->status === ChangeOrderStatus::Approved && $this->mayChange())
                    ->action(static function (ChangeOrder $record): void {
                        Refusal::guard(static fn () => app(ExecuteChangeOrder::class)->handle($record, (int) Auth::id()), 'اتسجل إنه اتنفذ');
                    }),
                Action::make('withdraw')->label('سحب')->icon('heroicon-o-x-mark')->color('gray')->requiresConfirmation()
                    ->visible(fn (ChangeOrder $record): bool => $record->status === ChangeOrderStatus::Proposed && $this->mayChange())
                    ->action(static function (ChangeOrder $record): void {
                        Refusal::guard(static fn () => app(WithdrawChangeOrder::class)->handle($record), 'اتسحب');
                    }),
            ]);
    }
}
