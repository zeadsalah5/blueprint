<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Support;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Finishing\Content\Enums\BlockType;
use Finishing\Content\Enums\CalloutKind;
use Finishing\Core\Filament\Support\LocaleTabs;

/**
 * The blocks an article body is made of.
 *
 * The names match `BlockType` exactly, because the enum is what the renderer
 * switches on and what `ArticleBody` reads. A block added here without a case
 * there is silently dropped on render — so neither list may grow alone.
 *
 * Translations are hand-keyed `ar` / `en` inside each block, as the service
 * blocks do: the whole `body` column is one JSON document (ADR 28).
 *
 * Plain text, not rich text, in every block. The reading column's typography
 * is the design's, the FAQ answers become JSON-LD that may carry no markup,
 * and an editor pasting styled Word output is the usual way a careful design
 * stops looking like one.
 */
final class ArticleBodyBlocks
{
    public static function make(string $name = 'body'): Builder
    {
        return Builder::make($name)
            ->label('المقال')
            ->blocks([
                self::lead(),
                self::heading(BlockType::Heading2, 'عنوان رئيسي (H2)', 'heroicon-o-h2'),
                self::heading(BlockType::Heading3, 'عنوان فرعي (H3)', 'heroicon-o-h3'),
                self::paragraph(),
                self::markedParagraph(),
                self::list(BlockType::BulletList, 'قائمة نقطية', 'heroicon-o-list-bullet'),
                self::list(BlockType::NumberedList, 'قائمة مرقمة', 'heroicon-o-numbered-list'),
                self::image(),
                self::gallery(),
                self::table(),
                self::quote(),
                self::callout(),
                self::internalLink(),
                self::serviceCard(),
                self::cta(),
                self::faq(),
            ])
            ->collapsible()
            ->blockNumbers(false)
            ->addActionLabel('أضف كتلة');
    }

    private static function lead(): Block
    {
        return Block::make(BlockType::Lead->value)
            ->label('فقرة افتتاحية')
            ->icon('heroicon-o-bars-3-bottom-right')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    Textarea::make("text.{$locale}")
                        ->label('النص')
                        ->rows(3)
                        ->required(LocaleTabs::isRequired($locale))
                        ->helperText('أول ما يقرأه الزائر، وأول ما تقتبسه أدوات الذكاء الاصطناعي. اجعلها إجابة مباشرة.'),
                ], 'lead-locales'),
            ]);
    }

    private static function heading(BlockType $type, string $label, string $icon): Block
    {
        return Block::make($type->value)
            ->label($label)
            ->icon($icon)
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("text.{$locale}")
                        ->label('العنوان')
                        ->required(LocaleTabs::isRequired($locale))
                        ->maxLength(160),
                ], $type->value.'-locales'),

                TextInput::make('anchor')
                    ->label('المرساة (اختياري، بحروف لاتينية)')
                    ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                    ->helperText('رابط ثابت لهذا القسم. اتركه فارغًا ليُشتق من العنوان — لكن تغيير العنوان حينها يغيّر الرابط.'),
            ]);
    }

    private static function paragraph(): Block
    {
        return Block::make(BlockType::Paragraph->value)
            ->label('فقرة')
            ->icon('heroicon-o-bars-3-bottom-left')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    Textarea::make("text.{$locale}")
                        ->label('النص')
                        ->rows(5)
                        ->required(LocaleTabs::isRequired($locale)),
                ], 'p-locales'),
            ]);
    }

    private static function markedParagraph(): Block
    {
        return Block::make(BlockType::MarkedParagraph->value)
            ->label('فقرة بتمييز')
            ->icon('heroicon-o-pencil')
            ->schema([
                Repeater::make('segments')
                    ->label('المقاطع')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            Textarea::make("text.{$locale}")
                                ->label('النص')
                                ->rows(2)
                                ->required(LocaleTabs::isRequired($locale)),
                        ], 'mp-locales'),

                        Toggle::make('mark')->label('مميّز'),
                    ])
                    ->addActionLabel('أضف مقطعًا')
                    ->collapsed()
                    ->helperText('المقاطع تُلصق كما هي، فاترك المسافات داخل النص نفسه.'),
            ]);
    }

    private static function list(BlockType $type, string $label, string $icon): Block
    {
        return Block::make($type->value)
            ->label($label)
            ->icon($icon)
            ->schema([
                Repeater::make('items')
                    ->label('البنود')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            Textarea::make("text.{$locale}")
                                ->label('البند')
                                ->rows(2)
                                ->required(LocaleTabs::isRequired($locale)),
                        ], $type->value.'-item-locales'),
                    ])
                    ->addActionLabel('أضف بندًا')
                    ->collapsed(),
            ]);
    }

    private static function image(): Block
    {
        return Block::make(BlockType::Image->value)
            ->label('صورة')
            ->icon('heroicon-o-photo')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("caption.{$locale}")->label('التعليق')->maxLength(200),
                ], 'img-locales'),
            ]);
    }

    private static function gallery(): Block
    {
        return Block::make(BlockType::Gallery->value)
            ->label('معرض صور')
            ->icon('heroicon-o-squares-2x2')
            ->schema([
                Repeater::make('items')
                    ->label('الصور')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("caption.{$locale}")->label('التعليق')->maxLength(200),
                        ], 'gallery-locales'),
                    ])
                    ->addActionLabel('أضف صورة')
                    ->collapsed(),
            ]);
    }

    private static function table(): Block
    {
        return Block::make(BlockType::Table->value)
            ->label('جدول')
            ->icon('heroicon-o-table-cells')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("caption.{$locale}")->label('عنوان الجدول')->maxLength(200),
                ], 'table-locales'),

                Toggle::make('has_head')->label('الصف الأول رؤوس أعمدة')->default(true),

                Repeater::make('rows')
                    ->label('الصفوف')
                    ->schema([
                        Repeater::make('cells')
                            ->label('الخلايا')
                            ->schema([
                                LocaleTabs::make(fn (string $locale): array => [
                                    TextInput::make("text.{$locale}")->label('النص')->maxLength(200),
                                ], 'cell-locales'),
                            ])
                            ->addActionLabel('أضف خلية')
                            ->collapsed(),
                    ])
                    ->addActionLabel('أضف صفًا')
                    ->collapsed()
                    // A real table, never a screenshot: the GEO rules say so,
                    // because a table in an image cannot be quoted or read.
                    ->helperText('جدول حقيقي، وليس صورة — أدوات الذكاء الاصطناعي لا تقرأ الصور.'),
            ]);
    }

    private static function quote(): Block
    {
        return Block::make(BlockType::Quote->value)
            ->label('اقتباس')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    Textarea::make("text.{$locale}")->label('النص')->rows(3)->required(LocaleTabs::isRequired($locale)),
                    TextInput::make("cite.{$locale}")->label('القائل')->maxLength(160),
                ], 'quote-locales'),
            ]);
    }

    private static function callout(): Block
    {
        return Block::make(BlockType::Callout->value)
            ->label('صندوق ملاحظة')
            ->icon('heroicon-o-information-circle')
            ->schema([
                Select::make('kind')
                    ->label('النوع')
                    ->options(array_combine(
                        array_map(static fn (CalloutKind $k): string => $k->value, CalloutKind::cases()),
                        array_map(static fn (CalloutKind $k): string => $k->label(), CalloutKind::cases()),
                    ))
                    ->default(CalloutKind::Info->value)
                    ->required()
                    ->native(false),

                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("heading.{$locale}")->label('العنوان (اختياري)')->maxLength(120),
                    Textarea::make("text.{$locale}")->label('النص')->rows(3)->required(LocaleTabs::isRequired($locale)),
                ], 'box-locales'),
            ]);
    }

    private static function internalLink(): Block
    {
        return Block::make(BlockType::InternalLink->value)
            ->label('رابط لمقال آخر')
            ->icon('heroicon-o-link')
            ->schema([
                TextInput::make('url')->label('الرابط')->required()->url(),

                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("heading.{$locale}")->label('السطر العلوي')->maxLength(80),
                    TextInput::make("text.{$locale}")->label('العنوان')->required(LocaleTabs::isRequired($locale))->maxLength(160),
                ], 'link-locales'),
            ]);
    }

    private static function serviceCard(): Block
    {
        return Block::make(BlockType::ServiceCard->value)
            ->label('بطاقة خدمة')
            ->icon('heroicon-o-wrench-screwdriver')
            ->schema([
                TextInput::make('url')->label('الرابط')->required()->url(),

                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("text.{$locale}")->label('اسم الخدمة')->required(LocaleTabs::isRequired($locale))->maxLength(160),
                    TextInput::make("summary.{$locale}")->label('سطر الوصف')->maxLength(200),
                ], 'svc-locales'),
            ]);
    }

    private static function cta(): Block
    {
        return Block::make(BlockType::CallToAction->value)
            ->label('دعوة لطلب عرض سعر')
            ->icon('heroicon-o-megaphone')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("heading.{$locale}")->label('العنوان')->maxLength(120),
                    TextInput::make("text.{$locale}")->label('السطر')->maxLength(200),
                    TextInput::make("button.{$locale}")->label('الزر')->maxLength(60),
                ], 'cta-locales'),
            ]);
    }

    private static function faq(): Block
    {
        return Block::make(BlockType::Faq->value)
            ->label('أسئلة داخل المقال')
            ->icon('heroicon-o-question-mark-circle')
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("heading.{$locale}")->label('العنوان')->maxLength(120),
                ], 'faqblock-locales'),

                Repeater::make('items')
                    ->label('الأسئلة')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("question.{$locale}")->label('السؤال')->required(LocaleTabs::isRequired($locale))->maxLength(200),
                            Textarea::make("answer.{$locale}")->label('الإجابة')->rows(3)->required(LocaleTabs::isRequired($locale)),
                        ], 'faqblock-item-locales'),
                    ])
                    ->addActionLabel('أضف سؤالًا')
                    ->collapsed()
                    // These become FAQPage JSON-LD, which may carry no markup
                    // and must read the same to a crawler as to a visitor.
                    ->helperText('تُصدَّر كبيانات FAQPage، فاكتبها نصًا عاديًا وبإجابة كاملة.'),
            ]);
    }
}
