<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CheckInsRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'checkIns';

    protected static ?string $title = 'الحضور';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user'))
            ->columns([
                TextColumn::make('day')->label('اليوم')->date('Y-m-d')->sortable(),
                TextColumn::make('user.name')->label('المشرف'),
                TextColumn::make('checked_in_at')->label('وقت الوصول')->dateTime('H:i', 'Africa/Cairo'),
            ])
            ->defaultSort('id', 'desc');
    }
}
