<?php

declare(strict_types=1);

namespace Finishing\Notifications\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Notifications\Actions\RetryMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\MessageStatus;
use Finishing\Notifications\Models\MessageLog;
use UnitEnum;

/** What was emailed to customers, and what never arrived. It is written by the system, so there is nothing to add or edit. */
class MessageLogResource extends Resource
{
    protected static ?string $model = MessageLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 14;

    protected static ?string $slug = 'messages';

    public static function getModelLabel(): string
    {
        return 'رسالة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'سجل الرسايل';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('الوقت')->dateTime('j M، g:i a', 'Africa/Cairo'),
                TextColumn::make('kind')->label('الرسالة')->formatStateUsing(static fn (MessageKind $state): string => $state->label())
                    ->description(static fn (MessageLog $record): string => $record->subject)->wrap(),
                TextColumn::make('email')->label('الإيميل')->searchable()->copyable(),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(static fn (MessageStatus $state): string => $state->label())
                    ->color(static fn (MessageStatus $state): string => $state->color())
                    ->tooltip(static fn (MessageLog $record): ?string => $record->status === MessageStatus::Sent ? 'سيرفر الإيميل استلمها. ده مش معناه إن العميل قراها.' : null)
                    ->description(static fn (MessageLog $record): ?string => $record->error)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')
                    ->options(array_column(array_map(static fn (MessageStatus $status): array => [$status->value, $status->label()], MessageStatus::cases()), 1, 0)),
                SelectFilter::make('kind')->label('الرسالة')->options(MessageKind::options()),
            ])
            ->recordActions([
                Action::make('retry')->label('ابعت تاني')->icon(Heroicon::OutlinedArrowPath)->requiresConfirmation()
                    ->visible(static fn (MessageLog $record): bool => $record->status === MessageStatus::Failed)
                    ->action(static function (MessageLog $record, RetryMessage $retry): void {
                        $retry->handle($record)
                            ? Notification::make()->success()->title('اتحطت في الطابور')->body('الحالة هتتغير خلال دقايق.')->send()
                            : Notification::make()->warning()->title('حد تاني بعتها خلاص')->send();
                    }),
            ])
            ->emptyStateHeading('مفيش رسايل')
            ->emptyStateDescription('كل إيميل بيتبعت لعميل بيظهر هنا لمدة 6 شهور. أكواد الدخول والتوقيع مابتتسجلش.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => Pages\ListMessageLogs::route('/')];
    }
}
