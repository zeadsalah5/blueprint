<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Aftercare\Filament\Support\WarrantyFields;
use Finishing\Aftercare\Models\WarrantyTemplate;
use Finishing\Catalog\Enums\PropertyType;
use UnitEnum;

/** What the company covers and for how long. Changing one changes no certificate that exists. */
class WarrantyTemplateResource extends Resource
{
    protected static ?string $model = WarrantyTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 12;

    public static function getModelLabel(): string
    {
        return 'قالب ضمان';
    }

    public static function getPluralModelLabel(): string
    {
        return 'قوالب الضمان';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('اسم القالب')->required()->maxLength(120),
            Select::make('property_type')->label('نوع الوحدة')->options(PropertyType::options())
                ->placeholder('كل الأنواع')->helperText('القالب من غير نوع بيتستخدم لأي وحدة مالهاش قالب خاص.'),
            ...WarrantyFields::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('القالب')->weight('bold'),
                TextColumn::make('property_type')->label('نوع الوحدة')->placeholder('كل الأنواع')
                    ->formatStateUsing(static fn (PropertyType $state): string => $state->label()),
                TextColumn::make('count')->label('البنود')->state(static fn (WarrantyTemplate $record): int => count($record->items)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('مفيش قوالب ضمان')
            ->emptyStateDescription('اكتب البنود اللي شركتك بتضمنها ومدة كل بند. من غير قالب مفيش شهادة بتتجهز.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarrantyTemplates::route('/'),
            'create' => Pages\CreateWarrantyTemplate::route('/create'),
            'edit' => Pages\EditWarrantyTemplate::route('/{record}/edit'),
        ];
    }
}
