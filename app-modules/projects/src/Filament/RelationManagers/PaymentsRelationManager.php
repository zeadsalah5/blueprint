<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Projects\Actions\RenderReceiptPdf;
use Finishing\Projects\Actions\ReversePayment;
use Finishing\Projects\Enums\PaymentMethod;
use Finishing\Projects\Filament\Support\PaymentActions;
use Finishing\Projects\Filament\Support\PaymentColumns;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentsRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'الإيصالات';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['request', 'recorder']))
            ->columns([
                TextColumn::make('reference')->label('الإيصال')->copyable()->weight('bold'),
                TextColumn::make('request.reference')->label('المطالبة'),
                PaymentColumns::money('amount', 'المبلغ'),
                TextColumn::make('method')->label('الطريقة')->formatStateUsing(static fn (PaymentMethod $state): string => $state->label())
                    ->description(static fn (Payment $record): ?string => $record->bank_reference),
                TextColumn::make('paid_on')->label('تاريخ الدفع')->date('Y-m-d'),
                TextColumn::make('recorder.name')->label('سجّلها')->placeholder('—')->description(static fn (Payment $record): ?string => $record->note),
                TextColumn::make('standing')->label('الحالة')->badge()
                    ->state(static fn (Payment $record): string => $record->reversed_at === null ? 'مسجلة' : 'ملغية')
                    ->color(static fn (Payment $record): string => $record->reversed_at === null ? 'success' : 'danger')
                    ->description(static fn (Payment $record): ?string => $record->reversal_reason),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('receipt')->label('PDF')->icon('heroicon-o-arrow-down-tray')->color('gray')
                    ->action(static fn (Payment $record): StreamedResponse => PaymentActions::download(app(RenderReceiptPdf::class)->handle($record), RenderReceiptPdf::fileName($record))),
                Action::make('reverse')->label('إلغاء')->icon('heroicon-o-arrow-uturn-left')->color('danger')
                    ->visible(static fn (Payment $record): bool => $record->reversed_at === null && PaymentActions::mayCollect())
                    ->modalDescription('المبلغ هيرجع مطلوب من العميل. السجل بيفضل موجود ومكتوب عليه إنه اتلغى.')
                    ->schema([PaymentActions::reason('سبب الإلغاء')])
                    ->action(static function (Payment $record, array $data): void {
                        Refusal::guard(static fn () => app(ReversePayment::class)->handle($record, (string) $data['reason'], (int) Auth::id()), 'الدفعة اتلغت');
                    }),
            ])
            ->emptyStateHeading('لسه مفيش دفعات مسجلة');
    }
}
