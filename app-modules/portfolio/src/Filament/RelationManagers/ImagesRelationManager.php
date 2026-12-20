<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Filament\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Portfolio\Enums\ProjectStage;
use Finishing\Portfolio\Models\ShowcaseImage;

/**
 * The project's photographs, by stage.
 *
 * Alt text is required in both languages. An image without it fails the SEO
 * checklist and is invisible to anyone using a screen reader, so the form
 * refuses it rather than the page apologising later.
 */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'الصور';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('stage')
                ->label('المرحلة')
                ->options(ProjectStage::options())
                ->default(ProjectStage::After->value)
                ->required()
                ->native(false),

            SpatieMediaLibraryFileUpload::make('photo')
                ->label('الصورة')
                ->collection(ShowcaseImage::MEDIA_PHOTO)
                ->image()
                ->imageEditor()
                ->maxSize(8192)
                ->required(),

            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("alt.{$locale}")
                    ->label('النص البديل')
                    ->required(LocaleTabs::isRequired($locale))
                    ->maxLength(180)
                    ->helperText('وصف ما في الصورة لمن لا يراها. ليس عنوانًا تسويقيًا.'),

                TextInput::make("caption.{$locale}")
                    ->label('التعليق')
                    ->maxLength(180),
            ], 'image-locales'),

            TextInput::make('sort')->label('الترتيب')->numeric()->integer()->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('alt')
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')
                    ->label('الصورة')
                    ->collection(ShowcaseImage::MEDIA_PHOTO)
                    ->conversion('thumb'),

                TextColumn::make('stage')
                    ->label('المرحلة')
                    ->badge()
                    ->formatStateUsing(static fn (ProjectStage $state): string => $state->label()),

                TextColumn::make('alt')->label('النص البديل')->wrap()->limit(70),
            ])
            ->filters([
                SelectFilter::make('stage')->label('المرحلة')->options(ProjectStage::options()),
            ])
            ->headerActions([CreateAction::make()->label('أضف صورة')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
