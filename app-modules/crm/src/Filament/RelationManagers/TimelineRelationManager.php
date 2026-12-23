<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Crm\Support\LeadTimeline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

/** What the system recorded about this lead. Read-only, like any log. */
class TimelineRelationManager extends RelationManager
{
    protected static string $relationship = 'activitiesAsSubject';

    protected static ?string $title = 'سجل النشاط';

    /** The log is as private as the lead it describes. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Auth::user()?->can('view', $ownerRecord) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            // The `created` entry repeats `lead.received` on the same second.
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with('causer')
                ->where(static fn (Builder $inner): Builder => $inner
                    ->whereNull('event')
                    ->orWhere('event', '!=', 'created')))
            ->columns([
                TextColumn::make('description')
                    ->label('ما حدث')
                    ->wrap()
                    ->state(static fn (Activity $record): string => LeadTimeline::describe($record)),
                TextColumn::make('causer.name')->label('بواسطة')->placeholder('النظام'),
                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('Y-m-d H:i')
                    ->timezone('Africa/Cairo'),
            ])
            // By id: several entries share one second, and the order they
            // were written in is the order they happened in.
            ->defaultSort('id', 'desc');
    }
}
