<?php

declare(strict_types=1);

namespace Finishing\Core\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Core\Filament\Support\ImageUpload;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Models\SiteImage;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Core\Support\Icons;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * The editorial content of the public site: hero, about, commitments, process,
 * property types and the site-wide FAQ.
 *
 * Every repeater here is reorderable and its order is what the page renders —
 * the position in the list, never a number typed into a field (ADR 35). The
 * icon pickers offer only the names in `Icons`, which are the glyphs the
 * design actually draws, so an editor cannot choose an icon that renders blank.
 */
class HomepageSettingsPage extends SettingsPage
{
    protected static string $settings = HomepageSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'الإعدادات';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'homepage';

    public static function canAccess(): bool
    {
        return Gate::allows('manage-homepage');
    }

    public function getTitle(): string
    {
        return 'محتوى الصفحة الرئيسية';
    }

    public static function getNavigationLabel(): string
    {
        return 'محتوى الصفحة الرئيسية';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الواجهة')
                    ->description('أول ما يراه الزائر. العنوان هو H1 الصفحة الوحيد.')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("hero_eyebrow.{$locale}")
                                ->label('السطر التمهيدي')
                                ->maxLength(120),
                            TextInput::make("hero_title.{$locale}")
                                ->label('العنوان الرئيسي')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(140),
                            Textarea::make("hero_text.{$locale}")
                                ->label('النص')
                                ->rows(3),
                            TextInput::make("hero_caption.{$locale}")
                                ->label('تعليق صورة الواجهة')
                                ->maxLength(120),
                        ], 'hero-locales'),

                        self::lines('hero', ['heroExplore' => 'زرار «استكشف»', 'heroVisit' => 'السطر تحت الأزرار']),

                        self::iconItems('scope_items', 'نطاق العمل', 'إضافة بند')
                            ->helperText('الشريط أسفل الواجهة. أربعة بنود في التصميم.'),
                    ]),

                // The images hang off a record of their own, saved with the page.
                Section::make('صور الواجهة')
                    ->description('الإطار الفاضي يظهر بلون العلامة وشعارها. اكتب «تعليق صورة الواجهة» بما يطابق الصورة الرئيسية.')
                    ->model(SiteImage::query()->firstOrCreate(['key' => SiteImage::HOMEPAGE]))
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        ImageUpload::make('hero_main', 'الصورة الرئيسية', SiteImage::HERO_MAIN, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                        ImageUpload::make('hero_side', 'الصورة الجانبية العليا', SiteImage::HERO_SIDE, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                        ImageUpload::make('hero_side_2', 'الصورة الجانبية السفلى', SiteImage::HERO_SIDE_TWO, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                    ]),

                Section::make('صور قسم «من نحن»')
                    ->model(SiteImage::query()->firstOrCreate(['key' => SiteImage::HOMEPAGE]))
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ImageUpload::make('about_main', 'الصورة الكبيرة', SiteImage::ABOUT_MAIN, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                        ImageUpload::make('about_side', 'الصورة الصغيرة فوقها', SiteImage::ABOUT_SIDE, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                    ]),

                Section::make('صور صفحات الخدمات')
                    ->description('الإطار الفاضي في صفحة «الخدمات» يظهر بلون العلامة وشعارها. ومن غير صورة للمراحل، مكانها مايظهرش.')
                    ->model(SiteImage::query()->firstOrCreate(['key' => SiteImage::HOMEPAGE]))
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ImageUpload::make('services_main', 'الصورة الكبيرة أول صفحة «الخدمات»', SiteImage::SERVICES_MAIN, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                        ImageUpload::make('services_rows', 'صورة طولية جنب المجموعة التانية', SiteImage::SERVICES_ROWS, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                        ImageUpload::make('services_split', 'صورة عرضية تحت عنوان المجموعة الخامسة', SiteImage::SERVICES_SPLIT, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                        ImageUpload::make('stages', 'جنب «مراحل التنفيذ» في كل خدمة مالهاش صورة خاصة', SiteImage::STAGES, 5120, 'لو فاضي، الصورة تفضل من غير وصف.'),
                    ]),

                Section::make('من نحن')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("about_title.{$locale}")
                                ->label('العنوان')
                                ->maxLength(140),
                            Textarea::make("about_text.{$locale}")
                                ->label('النص')
                                ->rows(4),
                            Textarea::make("about_quote.{$locale}")
                                ->label('الاقتباس')
                                ->rows(2),
                        ], 'about-locales'),

                        self::lines('who', ['whoEyebrow' => 'السطر التمهيدي']),

                        self::textItems('about_steps', 'طريقتنا', 'إضافة خطوة')
                            ->helperText('الترقيم يأتي من الترتيب، فلا داعي لكتابته.'),
                    ]),

                Section::make('لماذا نحن')
                    ->schema([
                        self::lines('why', ['whyEyebrow' => 'السطر التمهيدي', 'whyTitle' => 'العنوان', 'whyText' => 'النص']),
                        self::iconItems('strengths', 'الالتزامات', 'إضافة التزام')
                            ->helperText('وعود قليلة وواضحة. لا أرقام ولا نسب غير موثّقة.'),
                    ]),

                Section::make('طريقة العمل')
                    ->schema([
                        self::lines('proc', ['procEyebrow' => 'السطر التمهيدي', 'procTitle' => 'العنوان']),
                        self::textItems('process_steps', 'الخطوات', 'إضافة خطوة')
                            ->helperText('تظهر في الصفحة الرئيسية وفي كل صفحة منطقة.'),
                    ]),

                Section::make('أنواع الوحدات')
                    ->schema([
                        self::iconItems('property_types', 'الأنواع', 'إضافة نوع')
                            ->helperText('تظهر في صفحة الخدمة وصفحة المنطقة.'),
                    ]),

                Section::make('أسئلة شائعة')
                    ->schema([
                        self::lines('faq', ['faqEyebrow' => 'السطر التمهيدي', 'faqTitle' => 'العنوان']),
                        Repeater::make('faqs')
                            ->label('الأسئلة')
                            ->schema([
                                LocaleTabs::make(fn (string $locale): array => [
                                    TextInput::make("question_{$locale}")
                                        ->label('السؤال')
                                        ->required(LocaleTabs::isRequired($locale))
                                        ->maxLength(200),
                                    Textarea::make("answer_{$locale}")
                                        ->label('الإجابة')
                                        ->rows(4)
                                        ->required(LocaleTabs::isRequired($locale)),
                                ], 'faq-locales'),
                            ])
                            ->addActionLabel('إضافة سؤال')
                            ->reorderable()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['question_ar'] ?? null),
                    ]),

                Section::make('عناوين باقي الأقسام')
                    ->description('السطر الفاضي لا يظهر. الخدمات والمناطق والمستويات والمشاريع والآراء نفسها تتعدل من صفحاتها، والقسم اللي مالوش محتوى مايظهرش.')
                    ->schema([
                        Section::make('الخدمات')->collapsed()->schema([
                            self::lines('svc', ['svcEyebrow' => 'السطر التمهيدي', 'svcTitle' => 'العنوان', 'svcText' => 'النص']),
                        ]),
                        Section::make('المشاريع')->collapsed()->schema([
                            self::lines('proj', ['projEyebrow' => 'السطر التمهيدي', 'projTitle' => 'العنوان']),
                        ]),
                        Section::make('مستويات التشطيب')->collapsed()->schema([
                            self::lines('lvl', ['lvlEyebrow' => 'السطر التمهيدي', 'lvlTitle' => 'العنوان', 'lvlText' => 'النص', 'lvlHelp' => 'السطر تحت المستويات']),
                        ]),
                        Section::make('المناطق')->collapsed()->schema([
                            self::lines('area', ['areaEyebrow' => 'السطر التمهيدي', 'areaTitle' => 'العنوان', 'areaText' => 'النص', 'areaAsk' => 'السؤال جنب أزرار التواصل']),
                        ]),
                        Section::make('آراء العملاء')->collapsed()->schema([
                            self::lines('test', ['testEyebrow' => 'السطر التمهيدي', 'testTitle' => 'العنوان']),
                        ]),
                        Section::make('نموذج الطلب آخر الصفحة')->collapsed()->schema([
                            self::lines('cta', ['ctaEyebrow' => 'السطر التمهيدي', 'ctaTitle' => 'العنوان', 'ctaText' => 'النص']),
                        ]),
                    ]),

                Section::make('نصوص الطلب والتواصل')
                    ->description('جمل بتوعد الزائر بحاجة، زي مدة الرد. الجملة الفاضية لا تظهر، والنموذج نفسه يفضل ظاهر.')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("quote_title.{$locale}")
                                ->label('عنوان نموذج الطلب')
                                ->maxLength(140)
                                ->helperText('في صفحة الخدمات وصفحة كل خدمة.'),
                            Textarea::make("quote_text.{$locale}")
                                ->label('النص بجانب نموذج الطلب')
                                ->rows(2)
                                ->maxLength(300)
                                ->helperText('في صفحات الخدمات والمناطق.'),
                            Textarea::make("faq_text.{$locale}")
                                ->label('النص بجانب الأسئلة الشائعة')
                                ->rows(2)
                                ->maxLength(300)
                                ->helperText('في الصفحة الرئيسية. لو فاضي، أزرار التواصل اللي تحته تختفي معه.'),
                            Textarea::make("contact_text.{$locale}")
                                ->label('مقدمة صفحة التواصل')
                                ->rows(3)
                                ->maxLength(300)
                                ->helperText('وهي كمان وصف الصفحة في نتائج البحث.'),
                        ], 'promise-locales'),
                    ]),

                // The same two fields, limits and preview as the SEO tab of a
                // service. That tab hangs off a record, and this page has none.
                Section::make(__('seo.tab'))
                    ->description(__('seo.sectionHelp'))
                    ->columns(2)
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("seo_title.{$locale}")
                                ->label(__('seo.field.title'))
                                ->maxLength(120)
                                ->live(onBlur: true)
                                ->helperText(__('seo.field.titleHelp', ['min' => 30, 'max' => 60])),
                            Textarea::make("seo_description.{$locale}")
                                ->label(__('seo.field.description'))
                                ->rows(3)
                                ->maxLength(300)
                                ->live(onBlur: true)
                                ->helperText(__('seo.field.descriptionHelp', ['min' => 70, 'max' => 160])),
                        ], 'seo-locales'),

                        View::make('seo::filament.serp-preview')
                            ->viewData(fn (Get $get): array => [
                                'title' => $get('seo_title.'.LocaleTabs::PRIMARY),
                                'description' => $get('seo_description.'.LocaleTabs::PRIMARY),
                                'url' => (string) config('app.url'),
                            ]),
                    ]),
            ]);
    }

    /**
     * The fixed lines around one section, in both languages.
     *
     * @param  array<string, string>  $fields  key in `section_texts` => label
     */
    private static function lines(string $section, array $fields): Tabs
    {
        return LocaleTabs::make(static fn (string $locale): array => array_map(
            static fn (string $key, string $label): Textarea|TextInput => str_ends_with($key, 'Text')
                ? Textarea::make("section_texts.{$locale}.{$key}")->label($label)->rows(3)->maxLength(400)
                : TextInput::make("section_texts.{$locale}.{$key}")->label($label)->maxLength(160),
            array_keys($fields),
            array_values($fields),
        ), "{$section}-lines-locales");
    }

    /** A reorderable list of icon + title + text, the shape the design reuses. */
    private static function iconItems(string $name, string $label, string $addLabel): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->schema([
                TextInput::make('icon')
                    ->label('الأيقونة')
                    ->datalist(array_keys(Icons::all()))
                    ->helperText('اسم من مجموعة أيقونات التصميم'),
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("title_{$locale}")
                        ->label('العنوان')
                        ->required(LocaleTabs::isRequired($locale))
                        ->maxLength(120),
                    Textarea::make("text_{$locale}")
                        ->label('الوصف')
                        ->rows(2),
                ], "{$name}-locales"),
            ])
            ->addActionLabel($addLabel)
            ->reorderable()
            ->collapsed()
            ->itemLabel(fn (array $state): ?string => $state['title_ar'] ?? null);
    }

    /** The same list without an icon: a numbered step. */
    private static function textItems(string $name, string $label, string $addLabel): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("title_{$locale}")
                        ->label('العنوان')
                        ->required(LocaleTabs::isRequired($locale))
                        ->maxLength(120),
                    Textarea::make("text_{$locale}")
                        ->label('الوصف')
                        ->rows(2),
                ], "{$name}-locales"),
            ])
            ->addActionLabel($addLabel)
            ->reorderable()
            ->collapsed()
            ->itemLabel(fn (array $state): ?string => $state['title_ar'] ?? null);
    }
}
