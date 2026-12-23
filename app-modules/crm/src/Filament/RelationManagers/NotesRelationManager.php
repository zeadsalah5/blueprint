<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * What people wrote about this lead.
 *
 * Separate from the activity log, which records what the *system* did. "Rang
 * at six, asked us to call back after Friday" is not a state change and has no
 * schema, and squeezing it into the log's properties bag would make both
 * harder to read.
 *
 * This is also where a correction belongs. The lead's own contact fields are
 * read-only, because a lead is what the person said on the day (ADR 58) — so
 * "he says the number is actually …" goes here, attributed and dated, rather
 * than overwriting the record.
 *
 * A note cannot be edited, only added and deleted. An editable note is a note
 * nobody can rely on having read.
 */
class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    protected static ?string $title = 'الملاحظات';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')
                ->label('الملاحظة')
                ->required()
                ->rows(4)
                ->maxLength(2000)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('body')
            ->columns([
                TextColumn::make('body')->label('الملاحظة')->wrap(),
                TextColumn::make('author.name')->label('كتبها')->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('Y-m-d H:i')
                    ->timezone('Africa/Cairo')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('أضف ملاحظة')
                    // Stamped with whoever is signed in, not chosen from a
                    // list: a note nobody wrote is worth nothing, and letting
                    // the author be picked invites it.
                    ->mutateDataUsing(static function (array $data): array {
                        $data['user_id'] = Auth::id();

                        return $data;
                    }),
            ])
            ->recordActions([DeleteAction::make()]);
    }
}
