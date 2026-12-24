<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\MarkMessagesRead;
use Finishing\Projects\Actions\PostMessage;
use Finishing\Projects\Filament\Support\Refusal;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ProjectMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class MessagesRelationManager extends ProjectRelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'الرسائل';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user'))
            ->columns([
                TextColumn::make('from')->label('من')->weight('bold')
                    ->state(static fn (ProjectMessage $record): string => $record->isFromCustomer() ? 'العميل' : (string) $record->user?->name),
                TextColumn::make('body')->label('الرسالة')->wrap(),
                TextColumn::make('created_at')->label('الوقت')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->poll('15s')
            ->headerActions([
                Action::make('reply')->label('رد على العميل')->visible($this->mayChange())
                    ->schema([Textarea::make('body')->label('الرسالة')->required()->rows(4)->maxLength(2000)])
                    ->action(function (array $data): void {
                        $user = Auth::user();

                        if ($user instanceof User) {
                            Refusal::guard(fn () => app(PostMessage::class)->handle($this->project(), $user, (string) $data['body']), 'الرسالة اتبعتت');
                        }
                    }),
            ]);
    }

    /** Only whoever runs the project reads it for the company. */
    public function mount(): void
    {
        parent::mount();

        if ($this->mayChange()) {
            app(MarkMessagesRead::class)->handle($this->project(), byCustomer: false);
        }
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord instanceof Project ? $ownerRecord->messages()->whereNull('read_at')->whereNotNull('customer_id')->count() : 0;

        return $count > 0 ? (string) $count : null;
    }
}
