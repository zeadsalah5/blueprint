<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Dues;

use Filament\Actions\Action;
use Filament\Schemas\Components\Html;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Finishing\Projects\Actions\AcceptPaymentProof;
use Finishing\Projects\Actions\RejectPaymentProof;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Filament\Support\PaymentActions;
use Finishing\Projects\Filament\Support\PaymentColumns;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\PaymentProof;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ProofsWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PaymentActions::mayCollect();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('صور تحويل مستنية مراجعة')
            ->query(PaymentProof::query()->where('status', ProofStatus::Waiting)->with(['project.customer', 'request.payments', 'request.milestone']))
            ->columns([
                TextColumn::make('project.reference')->label('المشروع')->searchable()
                    ->description(static fn (PaymentProof $record): string => $record->project->customer->name)
                    ->url(static fn (PaymentProof $record): string => ProjectResource::getUrl('view', ['record' => $record->project])),
                TextColumn::make('request.milestone.name')->label('الدفعة')->wrap()->description(static fn (PaymentProof $record): string => $record->request->reference),
                PaymentColumns::money('owed', 'الباقي منها')->state(static fn (PaymentProof $record): int => $record->request->outstanding()),
                TextColumn::make('note')->label('كلام العميل')->wrap()->placeholder('—'),
                TextColumn::make('created_at')->label('اتبعتت')->dateTime('Y-m-d H:i', 'Africa/Cairo'),
            ])
            ->recordActions([
                Action::make('accept')->label('مراجعة وتأكيد')->icon('heroicon-o-check')->color('success')
                    ->modalDescription('أكّد بعد ما تلاقي المبلغ في الحساب فعلًا. الصورة لوحدها مش إثبات.')
                    ->fillForm(static fn (PaymentProof $record): array => PaymentActions::defaults($record->request))
                    ->schema([
                        Html::make(static fn (PaymentProof $record): HtmlString => new HtmlString(
                            '<a href="'.e($record->url()).'" target="_blank" rel="noopener"><img src="'.e($record->url()).'" alt="صورة التحويل" style="max-height: 50vh; margin-inline: auto"></a>',
                        )),
                        ...PaymentActions::entry(),
                    ])
                    ->action(static function (PaymentProof $record, array $data): void {
                        Refusal::guard(static fn () => app(AcceptPaymentProof::class)->handle($record, PaymentActions::read($data), (int) Auth::id()), 'الدفعة اتسجلت');
                    }),
                Action::make('reject')->label('رفض')->icon('heroicon-o-x-mark')->color('danger')
                    ->schema([PaymentActions::reason('السبب اللي هيقراه العميل')])
                    ->action(static function (PaymentProof $record, array $data): void {
                        Refusal::guard(static fn () => app(RejectPaymentProof::class)->handle($record, (string) $data['reason'], (int) Auth::id()), 'اترفضت');
                    }),
            ])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('مفيش صور مستنية');
    }
}
