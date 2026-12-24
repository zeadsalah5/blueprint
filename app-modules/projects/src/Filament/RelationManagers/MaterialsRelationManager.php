<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Projects\Actions\MoveMaterialRequest;
use Finishing\Projects\Enums\MaterialStatus;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\MaterialRequest;
use Illuminate\Database\Eloquent\Builder;

class MaterialsRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'materials';

    protected static ?string $title = 'الخامات';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user'))
            ->columns([
                TextColumn::make('name')->label('الخامة')->weight('bold')->wrap(),
                TextColumn::make('quantity')->label('الكمية'),
                TextColumn::make('needed_by')->label('مطلوبة قبل')->date('Y-m-d')->placeholder('—'),
                TextColumn::make('user.name')->label('طلبها'),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(static fn (MaterialStatus $state): string => $state->color())
                    ->formatStateUsing(static fn (MaterialStatus $state): string => $state->label()),
                TextColumn::make('requested_at')->label('وقت الطلب')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('move')->label('تغيير الحالة')->icon('heroicon-o-truck')->visible($this->mayChange())
                    ->fillForm(static fn (MaterialRequest $record): array => ['status' => $record->status->value])
                    ->schema([Select::make('status')->label('الحالة')->options(MaterialStatus::options())->required()])
                    ->action(static function (MaterialRequest $record, array $data): void {
                        $status = $data['status'] instanceof MaterialStatus ? $data['status'] : MaterialStatus::from((string) $data['status']);
                        Refusal::guard(static fn () => app(MoveMaterialRequest::class)->handle($record, $status), 'حالة الخامة اتغيرت');
                    }),
            ]);
    }
}
