<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Dues;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Finishing\Projects\Enums\MilestoneTrigger;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Filament\Support\PaymentActions;
use Finishing\Projects\Filament\Support\PaymentColumns;
use Finishing\Projects\Models\PaymentMilestone;
use Illuminate\Database\Eloquent\Builder;

class ReadyWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PaymentActions::mayCollect();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('جاهزة للإصدار')
            ->query(PaymentMilestone::query()->whereDoesntHave('request')->where(static fn (Builder $ready) => $ready
                ->where('trigger', MilestoneTrigger::AtOnce)
                ->orWhere(static fn (Builder $done) => $done->where('trigger', MilestoneTrigger::Phase)->whereHas('phase', static fn (Builder $phase) => $phase->where('progress', 100))))
                ->with(['project.customer', 'phase', 'request.payments', 'request.proofs']))
            ->columns([
                TextColumn::make('project.reference')->label('المشروع')->searchable()
                    ->description(static fn (PaymentMilestone $record): string => $record->project->customer->name)
                    ->url(static fn (PaymentMilestone $record): string => ProjectResource::getUrl('view', ['record' => $record->project])),
                TextColumn::make('name')->label('الدفعة')->wrap()->weight('bold'),
                PaymentColumns::money('amount', 'المبلغ'),
                TextColumn::make('phase.name')->label('المرحلة اللي خلصت')->placeholder('—'),
            ])
            ->recordActions([
                PaymentActions::issue(),
            ])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('مفيش دفعات جاهزة');
    }
}
