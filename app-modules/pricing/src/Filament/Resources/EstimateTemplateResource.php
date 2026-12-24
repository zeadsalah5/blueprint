<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Pricing\Models\EstimateTemplate;
use UnitEnum;

/** What the calculator counts for each kind of unit. */
class EstimateTemplateResource extends Resource
{
    protected static ?string $model = EstimateTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'التسعير';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'قالب تقدير';
    }

    public static function getPluralModelLabel(): string
    {
        return 'قوالب الحاسبة';
    }

    public static function form(Schema $schema): Schema
    {
        $quantity = static fn (string $name, string $label): TextInput => TextInput::make($name)
            ->label($label)->numeric()->minValue(0)->maxValue(9_999)->default(0)->required();

        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                Select::make('property_type')
                    ->label('نوع الوحدة')
                    ->options(PropertyType::options())
                    ->unique(ignoreRecord: true)
                    ->required()
                    ->native(false),
                Toggle::make('is_active')->label('متاح في الحاسبة')->default(true)->inline(false),
            ]),

            Repeater::make('items')
                ->label('البنود')
                ->helperText('الكمية = ثابت + (لكل متر × المساحة) + (لكل غرفة × الغرف) + (لكل حمام × الحمامات). لو البند «تشطيب كامل» متضيفش معاه بنوده المنفصلة، وإلا هتتحسب مرتين.')
                ->relationship()
                ->orderColumn('sort')
                ->minItems(1)
                ->columns(4)
                ->addActionLabel('إضافة بند')
                ->schema([
                    Select::make('service_id')->label('الخدمة')->options(PriceRuleResource::serviceOptions(...))
                        ->searchable()->required()->columnSpan(2),
                    Select::make('unit')->label('الوحدة')->options(PriceUnit::options())
                        ->default(PriceUnit::SquareMetre->value)->required()->native(false)
                        ->helperText('لازم تطابق وحدة السعر.'),
                    Toggle::make('is_optional')->label('إضافة اختيارية')->inline(false),
                    $quantity('qty_fixed', 'ثابت'),
                    $quantity('qty_per_sqm', 'لكل متر مربع'),
                    $quantity('qty_per_room', 'لكل غرفة'),
                    $quantity('qty_per_bathroom', 'لكل حمام'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('property_type')->label('نوع الوحدة')
                    ->formatStateUsing(static fn (PropertyType $state): string => $state->label()),
                TextColumn::make('items_count')->label('البنود')->counts('items'),
                IconColumn::make('is_active')->label('متاح')->boolean(),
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
            'index' => Pages\ListEstimateTemplates::route('/'),
            'create' => Pages\CreateEstimateTemplate::route('/create'),
            'edit' => Pages\EditEstimateTemplate::route('/{record}/edit'),
        ];
    }
}
