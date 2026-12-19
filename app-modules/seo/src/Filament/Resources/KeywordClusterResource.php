<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\Contracts\HasSeo;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Models\KeywordCluster;
use UnitEnum;

/**
 * Keyword clusters: which phrases the site targets, and which single page
 * owns each one.
 *
 * The table's "owning page" column is the whole feature. Keyword
 * cannibalisation is two of your own pages competing for one query, and it
 * is invisible until you look at it from the phrase's side rather than the
 * page's — which is what this screen does.
 */
class KeywordClusterResource extends Resource
{
    protected static ?string $model = KeywordCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static string|UnitEnum|null $navigationGroup = 'تحسين محركات البحث';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return 'مجموعة كلمات';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مجموعات الكلمات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('المجموعة')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('الاسم')
                        ->required()
                        ->maxLength(120)
                        ->helperText('اسم تصفه داخليًا، مثل «تشطيب شقق — التجمع».'),

                    Select::make('locale')
                        ->label('اللغة')
                        ->options(array_combine(Locales::SUPPORTED, ['العربية', 'English']))
                        ->default(Locales::DEFAULT)
                        ->required()
                        ->native(false),

                    Repeater::make('keywords')
                        ->label('الكلمات')
                        ->simple(TextInput::make('keyword')->label('كلمة')->required()->maxLength(160))
                        ->addActionLabel('إضافة كلمة')
                        ->reorderable()
                        ->columnSpanFull()
                        ->helperText('بالترتيب: الأهم أولًا.'),

                    Textarea::make('notes')
                        ->label('ملاحظات')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('المجموعة')->searchable()->sortable(),
                TextColumn::make('locale')->label('اللغة')->badge(),

                TextColumn::make('keywords')
                    ->label('الكلمات')
                    ->formatStateUsing(fn (mixed $state): string => is_array($state) ? implode('، ', array_slice($state, 0, 3)) : '')
                    ->wrap(),

                TextColumn::make('owner')
                    ->label('الصفحة المالكة')
                    ->state(function (KeywordCluster $record): string {
                        $owner = $record->owner?->seoable;

                        return $owner instanceof HasSeo
                            ? $owner->seoFallbackTitle(Locales::DEFAULT)
                            : '—';
                    })
                    ->description(fn (KeywordCluster $record): ?string => $record->owner === null
                        ? 'لم تُسند بعد — اربطها من تبويب SEO في الصفحة'
                        : null),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name')
            ->emptyStateHeading('لا توجد مجموعات كلمات بعد');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKeywordClusters::route('/'),
            'create' => Pages\CreateKeywordCluster::route('/create'),
            'edit' => Pages\EditKeywordCluster::route('/{record}/edit'),
        ];
    }
}
