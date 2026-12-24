<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReportsRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'reports';

    protected static ?string $title = 'التقارير اليومية';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user')->withCount('photos'))
            ->columns([
                TextColumn::make('day')->label('اليوم')->date('Y-m-d')->sortable(),
                TextColumn::make('user.name')->label('كتبه'),
                TextColumn::make('note')->label('التقرير')->wrap()->placeholder('من غير ملاحظات'),
                TextColumn::make('photos_count')->label('الصور'),
                TextColumn::make('reported_at')->label('اتكتب')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }
}
