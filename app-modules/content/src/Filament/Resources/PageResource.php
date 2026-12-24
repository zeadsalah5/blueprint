<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Content\Enums\PageKey;
use Finishing\Content\Filament\Support\ArticleBodyBlocks;
use Finishing\Content\Models\Page;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Seo\Filament\Support\SeoFields;
use UnitEnum;

/** The fixed pages. The set is closed, so there is no create and no delete. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'المحتوى';

    protected static ?int $navigationSort = 40;

    public static function getModelLabel(): string
    {
        return 'صفحة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الصفحات الثابتة';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('العنوان')->schema([
                LocaleTabs::make(static fn (string $locale): array => [
                    TextInput::make("title.{$locale}")->label('العنوان')
                        ->required(LocaleTabs::isRequired($locale))->maxLength(200),
                    Textarea::make("excerpt.{$locale}")->label('سطر تعريفي')->rows(2)->maxLength(400),
                ], 'page-locales'),
            ]),
            Section::make('المحتوى')
                ->description('أي نص بين قوسين مثل [اكتب المدة] محتاج قرار منك، والصفحة لن تُنشر قبل استبداله. النصوص القانونية مسودات: راجعها مع محامٍ.')
                ->schema([ArticleBodyBlocks::make()->label('المحتوى')]),
            SeoFields::section()->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('الصفحة')
                    ->formatStateUsing(static fn (PageKey $state): string => $state->label()),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(static fn (PublishStatus $state): string => $state->label())
                    ->color(static fn (PublishStatus $state): string => $state->color()),
                TextColumn::make('updated_at')->label('آخر تعديل')->since(),
            ])
            ->recordActions([EditAction::make()])
            ->paginated(false);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
