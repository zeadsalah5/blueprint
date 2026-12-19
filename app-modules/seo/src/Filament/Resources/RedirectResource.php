<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Seo\Models\Redirect;
use UnitEnum;

/**
 * The redirect manager.
 *
 * Most rows here write themselves: renaming a slug leaves one behind, which
 * is the rule in CLAUDE.md and the reason the table usually needs no
 * attention. The screen exists for the rest — a URL printed on a flyer, a
 * page moved by hand, a dead link somebody reported — and for the hit
 * counter, which is the only honest way to tell whether an old URL still
 * matters.
 */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'تحسين محركات البحث';

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return 'تحويل';
    }

    public static function getPluralModelLabel(): string
    {
        return 'التحويلات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('التحويل')
                ->columns(2)
                ->schema([
                    TextInput::make('from_path')
                        ->label('من')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->prefix('/')
                        ->dehydrateStateUsing(static fn (?string $state): string => Redirect::normalise((string) $state))
                        ->helperText('المسار القديم بدون النطاق، مثل services/old-slug'),

                    TextInput::make('to_path')
                        ->label('إلى')
                        ->required()
                        ->maxLength(255)
                        ->prefix('/')
                        ->dehydrateStateUsing(static fn (?string $state): string => Redirect::normalise((string) $state)),

                    Select::make('status')
                        ->label('النوع')
                        ->options([
                            301 => '301 — نقل دائم',
                            302 => '302 — نقل مؤقت',
                        ])
                        ->default(301)
                        ->required()
                        ->native(false)
                        ->helperText('الدائم هو الصحيح لتغيير مسار؛ المؤقت لا ينقل ترتيب الصفحة.'),

                    Toggle::make('is_active')
                        ->label('مفعّل')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label('من')->prefix('/')->searchable()->wrap(),
                TextColumn::make('to_path')->label('إلى')->prefix('/')->searchable()->wrap(),
                TextColumn::make('status')->label('النوع')->badge(),

                TextColumn::make('source')
                    ->label('المصدر')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === Redirect::SOURCE_AUTO ? 'تلقائي' : 'يدوي')
                    ->color(fn (string $state): string => $state === Redirect::SOURCE_AUTO ? 'gray' : 'primary'),

                TextColumn::make('hits')->label('الزيارات')->sortable(),
                TextColumn::make('last_hit_at')->label('آخر زيارة')->dateTime('Y-m-d')->placeholder('—'),
                IconColumn::make('is_active')->label('مفعّل')->boolean(),
            ])
            ->filters([
                SelectFilter::make('source')->label('المصدر')->options([
                    Redirect::SOURCE_AUTO => 'تلقائي',
                    Redirect::SOURCE_MANUAL => 'يدوي',
                ]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('hits', 'desc')
            ->emptyStateHeading('لا توجد تحويلات — وهذا جيد');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRedirects::route('/'),
            'create' => Pages\CreateRedirect::route('/create'),
            'edit' => Pages\EditRedirect::route('/{record}/edit'),
        ];
    }
}
