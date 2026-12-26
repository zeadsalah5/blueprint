<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Dues;

use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Filament\Support\PaymentActions;
use Finishing\Projects\Filament\Support\PaymentColumns;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\PaymentRequest;

class OwedWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PaymentActions::mayCollect();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('مطلوب من العملاء')
            ->query(PaymentMilestone::query()
                ->whereIn('id', PaymentRequest::query()->unpaid()->select('payment_milestone_id'))
                ->orderBy(PaymentRequest::query()->standing()->whereColumn('payment_milestone_id', 'payment_milestones.id')->select('due_on')->limit(1))
                ->with(['project.customer', 'phase', 'request.payments', 'request.proofs']))
            ->columns([
                TextColumn::make('project.reference')->label('المشروع')->searchable()
                    ->description(static fn (PaymentMilestone $record): string => $record->project->customer->name)
                    ->url(static fn (PaymentMilestone $record): string => ProjectResource::getUrl('view', ['record' => $record->project])),
                ...PaymentColumns::milestone(),
            ])
            ->recordActions([
                PaymentActions::record(),
                ActionGroup::make([PaymentActions::pdf(), PaymentActions::cancel()]),
            ])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('مفيش حاجة مطلوبة من حد');
    }
}
