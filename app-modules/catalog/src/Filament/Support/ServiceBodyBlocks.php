<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Support;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Material;
use Finishing\Core\Filament\Support\LocaleTabs;

/**
 * The Builder blocks a service page is made of.
 *
 * CLAUDE.md: "templates fix the order, editors fill content; empty optional
 * blocks are not rendered". The order below is the order the public template
 * renders, and an editor adds only the blocks they have something to say in.
 *
 * Translations are hand-keyed `ar` / `en` inside each block rather than going
 * through spatie/laravel-translatable: the whole `body` column is one JSON
 * document, so the blocks carry their own locales (same reasoning as ADR 28).
 */
final class ServiceBodyBlocks
{
    public static function make(string $name = 'body'): Builder
    {
        return Builder::make($name)
            ->label('محتوى الصفحة')
            ->blocks([
                self::overview(),
                self::checklist(),
                self::stages(),
                self::materials(),
                self::levels(),
                self::faqs(),
            ])
            ->collapsible()
            ->blockNumbers(false)
            ->columnSpanFull();
    }

    /** Opening prose. One per page in practice, though nothing forces that. */
    private static function overview(): Block
    {
        return Block::make('overview')
            ->label('نظرة عامة')
            ->icon('heroicon-o-document-text')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("heading.{$locale}")
                        ->label('العنوان')
                        ->maxLength(120),
                    RichEditor::make("content.{$locale}")
                        ->label('النص')
                        ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link'])
                        ->required(LocaleTabs::isRequired($locale)),
                ], 'overview-locales'),
            ]);
    }

    /** "ما يشمله العمل" — the included checklist. */
    private static function checklist(): Block
    {
        return Block::make('checklist')
            ->label('ما يشمله العمل')
            ->icon('heroicon-o-check-circle')
            ->schema([
                Repeater::make('items')
                    ->label('البنود')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("text.{$locale}")
                                ->label('البند')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(160),
                        ], 'checklist-locales'),
                    ])
                    ->addActionLabel('إضافة بند')
                    ->reorderable()
                    ->collapsed(),
            ]);
    }

    /** "مراحل التنفيذ" — the stages timeline. */
    private static function stages(): Block
    {
        return Block::make('stages')
            ->label('مراحل التنفيذ')
            ->icon('heroicon-o-queue-list')
            ->schema([
                Repeater::make('items')
                    ->label('المراحل')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("title.{$locale}")
                                ->label('اسم المرحلة')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(120),
                            TextInput::make("description.{$locale}")
                                ->label('وصف قصير')
                                ->maxLength(240),
                            // What the customer has in hand when the stage
                            // ends. The public timeline prints it as
                            // "تستلم: …" and simply omits the line when it is
                            // blank, so a stage with no deliverable cannot
                            // imply one.
                            TextInput::make("output.{$locale}")
                                ->label('ما يستلمه العميل')
                                ->maxLength(160),
                        ], 'stage-locales'),
                        TextInput::make('duration_days')
                            ->label('المدة بالأيام')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            // Nullable: a stage with no agreed duration shows
                            // none rather than an invented one.
                            ->helperText('اتركه فارغًا إذا لم تكن المدة محددة'),
                    ])
                    ->addActionLabel('إضافة مرحلة')
                    ->reorderable()
                    ->collapsed(),
            ]);
    }

    /**
     * "الخامات" — the materials this service is quoted with.
     *
     * Stores material ulids rather than ids: the ulid is the public key
     * (HasUlid), so the block survives a reseed and can be rendered by the
     * public page without exposing row counts.
     */
    private static function materials(): Block
    {
        return Block::make('materials')
            ->label('الخامات')
            ->icon('heroicon-o-cube')
            ->schema([
                Select::make('material_ulids')
                    ->label('الخامات المستخدمة')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => CatalogOptions::labelled(Material::class, 'ulid'))
                    ->helperText('اتركه فارغًا إذا لم تُحدَّد الخامات بعد'),
            ]);
    }

    /**
     * "مستويات التشطيب" — which finishing levels this service is offered at.
     *
     * Stores level keys, not ids: the keys are the QualityTier enum values and
     * are stable, while an id would break if the levels were ever reseeded.
     */
    private static function levels(): Block
    {
        return Block::make('levels')
            ->label('مستويات التشطيب')
            ->icon('heroicon-o-adjustments-horizontal')
            ->schema([
                CheckboxList::make('level_keys')
                    ->label('المستويات المتاحة')
                    ->options(fn (): array => CatalogOptions::labelled(FinishingLevel::class, 'key'))
                    ->columns(2),
            ]);
    }

    /** "أسئلة شائعة" — the FAQ block the seo module turns into FAQPage JSON-LD. */
    private static function faqs(): Block
    {
        return Block::make('faqs')
            ->label('أسئلة شائعة')
            ->icon('heroicon-o-question-mark-circle')
            ->schema([
                Repeater::make('items')
                    ->label('الأسئلة')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("question.{$locale}")
                                ->label('السؤال')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(200),
                            RichEditor::make("answer.{$locale}")
                                ->label('الإجابة')
                                ->toolbarButtons(['bold', 'italic', 'bulletList', 'link'])
                                ->required(LocaleTabs::isRequired($locale)),
                        ], 'faq-locales'),
                    ])
                    ->addActionLabel('إضافة سؤال')
                    ->reorderable()
                    ->collapsed(),
            ]);
    }
}
