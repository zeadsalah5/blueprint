<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Seo\Models\NotFoundHit;
use Finishing\Seo\Models\Redirect;
use UnitEnum;

/**
 * The 404 log: paths somebody asked for that do not exist, most-asked first.
 *
 * Read-only except for the one action that matters — turning a row into a
 * redirect. That is the whole workflow: look at what people and crawlers are
 * still asking for, and send the ones worth sending somewhere real.
 *
 * Creating the redirect deletes the row, because the path is no longer a 404
 * and leaving it would make the list lie about what is still broken.
 */
class NotFoundHitResource extends Resource
{
    protected static ?string $model = NotFoundHit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'تحسين محركات البحث';

    protected static ?int $navigationSort = 30;

    public static function getModelLabel(): string
    {
        return 'رابط مكسور';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الروابط المكسورة';
    }

    public static function canCreate(): bool
    {
        // These are recorded by visitors, not written by staff.
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('path')->label('المسار')->disabled()->prefix('/'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label('المسار')->prefix('/')->searchable()->wrap(),
                TextColumn::make('hits')->label('عدد المحاولات')->sortable()->badge()
                    ->color(fn (int $state): string => $state >= 10 ? 'danger' : 'gray'),
                TextColumn::make('last_referrer')->label('المصدر')->placeholder('—')->wrap()->toggleable(),
                TextColumn::make('last_hit_at')->label('آخر محاولة')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('redirect')
                    ->label('أنشئ تحويلًا')
                    ->icon(Heroicon::OutlinedArrowUturnRight)
                    ->color('primary')
                    ->schema([
                        TextInput::make('to_path')
                            ->label('إلى')
                            ->required()
                            ->prefix('/')
                            ->maxLength(255)
                            ->helperText('المسار الصحيح بدون النطاق، مثل services/apartment-finishing'),
                    ])
                    ->action(function (NotFoundHit $record, array $data): void {
                        Redirect::query()->updateOrCreate(
                            ['from_path' => $record->path],
                            [
                                'to_path' => Redirect::normalise((string) $data['to_path']),
                                'status' => 301,
                                'source' => Redirect::SOURCE_MANUAL,
                                'is_active' => true,
                            ],
                        );

                        // The path is no longer a 404; leaving the row would
                        // make this list lie about what is still broken.
                        $record->delete();

                        Notification::make()->success()->title('تم إنشاء التحويل')->send();
                    }),

                DeleteAction::make(),
            ])
            ->defaultSort('hits', 'desc')
            ->emptyStateHeading('لا توجد روابط مكسورة مسجلة');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNotFoundHits::route('/'),
        ];
    }
}
