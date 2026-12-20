<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Filament\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Portfolio\Models\Testimonial;

/**
 * What the client said about this project.
 *
 * Two switches, both required before a word of it renders (ADR 13):
 * `is_approved` is the company's editorial decision, `has_consent` is the
 * client's permission. The second is not the company's to assume, which is
 * why the form states what it means and the model stamps the date.
 */
class TestimonialsRelationManager extends RelationManager
{
    protected static string $relationship = 'testimonials';

    protected static ?string $title = 'آراء العملاء';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('display_name')
                ->label('الاسم كما يظهر')
                ->required()
                ->maxLength(120)
                ->helperText('ما وافق العميل على نشره — غالبًا الاسم الأول وحرف. هذا جزء من الموافقة نفسها.'),

            Select::make('customer_id')
                ->label('العميل')
                ->relationship('customer', 'name')
                ->searchable()
                ->preload()
                ->native(false),

            LocaleTabs::make(fn (string $locale): array => [
                Textarea::make("body.{$locale}")
                    ->label('النص')
                    ->rows(4)
                    ->required(LocaleTabs::isRequired($locale)),
            ], 'testimonial-locales'),

            Select::make('rating')
                ->label('التقييم')
                ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])
                ->native(false)
                ->helperText('اتركه فارغًا إن لم يعطِ العميل تقييمًا. لا تفترض خمسة.'),

            Toggle::make('is_approved')
                ->label('اعتمده المحرر'),

            Toggle::make('has_consent')
                ->label('وافق العميل على النشر')
                ->helperText('لا تُفعّله إلا بموافقة فعلية. يُسجَّل تاريخها تلقائيًا، وسحبها يمحوه.'),

            TextInput::make('sort')->label('الترتيب')->numeric()->integer()->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('display_name')
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('display_name')->label('الاسم'),
                TextColumn::make('body')->label('النص')->wrap()->limit(70),
                TextColumn::make('rating')->label('التقييم')->placeholder('—')->alignCenter(),
                IconColumn::make('is_approved')->label('معتمد')->boolean(),
                IconColumn::make('has_consent')->label('موافقة')->boolean(),
                IconColumn::make('publishable')
                    ->label('يظهر')
                    ->boolean()
                    ->state(static fn (Testimonial $record): bool => $record->isPublishable())
                    ->tooltip('يحتاج الاعتماد والموافقة معًا.'),
                TextColumn::make('consent_recorded_at')
                    ->label('تاريخ الموافقة')
                    ->dateTime('Y-m-d')
                    ->timezone('Africa/Cairo')
                    ->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()->label('أضف رأيًا')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
