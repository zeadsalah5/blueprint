<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Projects\Models\PhaseTemplate;
use UnitEnum;

/** The phases a project starts with. Changing one changes no project that has started. */
class PhaseTemplateResource extends Resource
{
    protected static ?string $model = PhaseTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return 'قالب مراحل';
    }

    public static function getPluralModelLabel(): string
    {
        return 'قوالب المراحل';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('اسم القالب')->required()->maxLength(120),
            Select::make('property_type')->label('نوع الوحدة')->options(PropertyType::options())
                ->placeholder('كل الأنواع')->helperText('القالب من غير نوع بيتستخدم لأي وحدة مالهاش قالب خاص.'),
            Repeater::make('phases')->label('المراحل بالترتيب')->minItems(1)->required()->reorderable()
                ->addActionLabel('إضافة مرحلة')
                ->schema([
                    TextInput::make('name')->label('المرحلة')->required()->maxLength(160),
                    TagsInput::make('tasks')->label('المهام')->placeholder('اكتب المهمة واضغط Enter')->nestedRecursiveRules(['max:200']),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('القالب')->weight('bold'),
                TextColumn::make('property_type')->label('نوع الوحدة')->placeholder('كل الأنواع')
                    ->formatStateUsing(static fn (PropertyType $state): string => $state->label()),
                TextColumn::make('count')->label('المراحل')->state(static fn (PhaseTemplate $record): int => count($record->phases)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPhaseTemplates::route('/'),
            'create' => Pages\CreatePhaseTemplate::route('/create'),
            'edit' => Pages\EditPhaseTemplate::route('/{record}/edit'),
        ];
    }
}
