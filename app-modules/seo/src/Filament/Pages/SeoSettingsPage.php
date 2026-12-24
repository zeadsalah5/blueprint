<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Seo\Settings\SeoSettings;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * The crawler settings, chiefly the AI one.
 *
 * It is the company's content, so whether ChatGPT and Perplexity may read it
 * is the company's decision — and a decision like that should not need a
 * developer. The default is to allow them, which is the blueprint's
 * argument: being quotable in those answers is the opening most competitors
 * in this market have left open.
 */
class SeoSettingsPage extends SettingsPage
{
    protected static string $settings = SeoSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static string|UnitEnum|null $navigationGroup = 'تحسين محركات البحث';

    protected static ?int $navigationSort = 40;

    protected static ?string $slug = 'seo-settings';

    public static function canAccess(): bool
    {
        return Gate::allows('manage-crawlers');
    }

    public function getTitle(): string
    {
        return 'إعدادات الزواحف';
    }

    public static function getNavigationLabel(): string
    {
        return 'إعدادات الزواحف';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('ملفات الزواحف')
                ->description('يُولَّد robots.txt وllms.txt من قاعدة البيانات عند كل طلب، فأي تغيير هنا يسري فورًا.')
                ->schema([
                    Toggle::make('allow_ai_crawlers')
                        ->label('اسمح لزواحف الذكاء الاصطناعي')
                        ->helperText('GPTBot وClaudeBot وPerplexityBot وغيرها. السماح يزيد فرصة اقتباس الموقع في إجابات هذه الأدوات؛ المنع يخفيه عنها.'),

                    Toggle::make('publish_llms_txt')
                        ->label('انشر ملف llms.txt')
                        ->helperText('ملخص بصيغة Markdown للشركة وخدماتها ومناطقها، يُولَّد من البيانات الحية.'),

                    Textarea::make('robots_extra')
                        ->label('أسطر إضافية في robots.txt')
                        ->rows(4)
                        ->helperText('تُضاف كما هي. اتركها فارغة إلا لو كنت تعرف ما تكتب.'),
                ]),
        ]);
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ إعدادات الزواحف';
    }
}
