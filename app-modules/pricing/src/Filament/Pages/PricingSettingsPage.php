<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Pricing\Actions\PublishPriceIndex;
use Finishing\Pricing\Actions\PublishPricing;
use Finishing\Pricing\Filament\Resources\PriceRuleResource;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Settings\PricingSettings;
use Finishing\Pricing\Support\PriceIndexVisibility;
use Finishing\Pricing\Support\PricingVisibility;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use UnitEnum;

/** Shows or hides the public pricing pages, and holds the words on them. */
class PricingSettingsPage extends SettingsPage
{
    protected static string $settings = PricingSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'التسعير';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'pricing-settings';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', PriceRule::class) ?? false;
    }

    public function getTitle(): string
    {
        return 'إعدادات الأسعار';
    }

    public static function getNavigationLabel(): string
    {
        return 'إعدادات الأسعار';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('الظهور للزوار')->schema([
                Toggle::make('is_public')
                    ->label('إظهار صفحة الأسعار والحاسبة للزوار')
                    ->helperText('محتاجة أسعار ومستوى تشطيب مفعّل واحد على الأقل. وهي مخفية تقدر تراجعها بنفسك وأنت مسجّل دخول: '.lroute('prices').' و '.lroute('calculator')),
                Toggle::make('index_is_public')
                    ->label('إظهار مؤشر الأسعار للزوار')
                    ->helperText('الصفحة بتظهر لوحدها لما يبقى فيه 10 عروض مقبولة لوحدات كاملة من نفس المستوى في آخر 6 شهور. '.lroute('price-index')),
            ]),

            Section::make('صفحة الأسعار')->schema([
                Select::make('headline_service_id')
                    ->label('الخدمة الرئيسية')
                    ->options(PriceRuleResource::serviceOptions(...))
                    ->searchable()
                    ->helperText('سعر المتر بتاعها هو أول جملة في الصفحة. اتركها فارغة لاختيار أول خدمة مسعّرة بالمتر.'),

                Repeater::make('faqs')
                    ->label('أسئلة شائعة عن الأسعار')
                    ->schema([
                        LocaleTabs::make(static fn (string $locale): array => [
                            TextInput::make("question_{$locale}")->label('السؤال')
                                ->required(LocaleTabs::isRequired($locale))->maxLength(200),
                            Textarea::make("answer_{$locale}")->label('الإجابة')->rows(3)
                                ->required(LocaleTabs::isRequired($locale)),
                        ], 'pricing-faq-locales'),
                    ])
                    ->addActionLabel('إضافة سؤال')
                    ->collapsed()
                    ->itemLabel(static fn (array $state): ?string => $state['question_ar'] ?? null),
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['is_public'] = app(PricingVisibility::class)->isPublic();
        $data['index_is_public'] = app(PriceIndexVisibility::class)->isPublic();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        try {
            app(PublishPricing::class)->handle((bool) $data['is_public']);
        } catch (InvalidArgumentException) {
            Notification::make()->danger()->title('مفيش أسعار تتعرض. أضف الأسعار، وفعّل مستويات التشطيب بعد كتابة مكوناتها.')->send();

            $this->halt();
        }

        app(PublishPriceIndex::class)->handle((bool) $data['index_is_public']);

        return [
            'headline_service_id' => blank($data['headline_service_id'] ?? null) ? null : (int) $data['headline_service_id'],
            'faqs' => array_values((array) ($data['faqs'] ?? [])),
        ];
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ إعدادات الأسعار';
    }
}
