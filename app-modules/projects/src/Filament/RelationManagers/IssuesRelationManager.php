<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Projects\Actions\ResolveIssue;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\SiteIssue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class IssuesRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'issues';

    protected static ?string $title = 'المشاكل';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user')->withCount('photos'))
            ->columns([
                TextColumn::make('title')->label('المشكلة')->weight('bold')->wrap(),
                TextColumn::make('details')->label('التفاصيل')->wrap()->placeholder('—'),
                TextColumn::make('user.name')->label('بلّغ عنها'),
                TextColumn::make('photos_count')->label('الصور'),
                TextColumn::make('reported_at')->label('وقت البلاغ')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
                TextColumn::make('resolved_at')->label('اتحلت')->dateTime('Y-m-d H:i', 'Africa/Cairo')->placeholder('مفتوحة'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('resolve')->label('اتحلت')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (SiteIssue $record): bool => $record->resolved_at === null && $this->mayChange())
                    ->action(static function (SiteIssue $record): void {
                        Refusal::guard(static fn () => app(ResolveIssue::class)->handle($record, true, (int) Auth::id()), 'المشكلة اتقفلت');
                    }),
                Action::make('reopen')->label('فتحها تاني')->color('gray')
                    ->visible(fn (SiteIssue $record): bool => $record->resolved_at !== null && $this->mayChange())
                    ->action(static function (SiteIssue $record): void {
                        Refusal::guard(static fn () => app(ResolveIssue::class)->handle($record, false), 'المشكلة اتفتحت تاني');
                    }),
            ]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord instanceof Project ? $ownerRecord->issues()->whereNull('resolved_at')->count() : 0;

        return $count > 0 ? (string) $count : null;
    }
}
