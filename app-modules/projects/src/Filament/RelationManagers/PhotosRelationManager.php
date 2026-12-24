<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Projects\Actions\HidePhoto;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\ReportPhoto;

class PhotosRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = 'الصور';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('preview')->label('الصورة')->state(static fn (ReportPhoto $record): string => $record->url(400))
                    ->imageSize(120)->url(static fn (ReportPhoto $record): string => $record->url(1600), shouldOpenInNewTab: true),
                TextColumn::make('seen')->label('العميل')->badge()
                    ->state(static fn (ReportPhoto $record): string => match (true) {
                        $record->site_issue_id !== null => 'صورة مشكلة، داخلية',
                        $record->hidden_at !== null => 'مخفية',
                        default => 'ظاهرة',
                    })
                    ->color(static fn (ReportPhoto $record): string => $record->isForCustomer() ? 'success' : 'gray'),
                TextColumn::make('created_at')->label('وصلت')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('hide')->label('إخفاء عن العميل')->icon('heroicon-o-eye-slash')->color('warning')
                    ->visible(fn (ReportPhoto $record): bool => $record->isForCustomer() && $this->mayChange())
                    ->action(static function (ReportPhoto $record): void {
                        Refusal::guard(static fn () => app(HidePhoto::class)->handle($record, true), 'الصورة اتخفت عن العميل');
                    }),
                Action::make('show')->label('إظهار للعميل')->icon('heroicon-o-eye')
                    ->visible(fn (ReportPhoto $record): bool => $record->hidden_at !== null && $this->mayChange())
                    ->action(static function (ReportPhoto $record): void {
                        Refusal::guard(static fn () => app(HidePhoto::class)->handle($record, false), 'الصورة ظهرت للعميل');
                    }),
            ]);
    }
}
