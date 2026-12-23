<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Crm\Support\DraftFiles;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * What the quote wizard asks and accepts, editable without a deploy.
 *
 * Services are not listed here: the wizard offers the published catalogue, and
 * a second list would be free to disagree with it.
 */
class QuoteFormSettingsPage extends SettingsPage
{
    protected static string $settings = QuoteFormSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'الإعدادات';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'quote-form';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
        ]);
    }

    public function getTitle(): string
    {
        return 'نموذج عرض السعر';
    }

    public static function getNavigationLabel(): string
    {
        return 'نموذج عرض السعر';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('الأسئلة')->columns(2)->schema([
                Toggle::make('require_email')->label('البريد الإلكتروني إجباري'),
                Toggle::make('require_size')->label('المساحة إجبارية'),

                Repeater::make('budget_bands')
                    ->label('شرائح الميزانية')
                    ->helperText('اكتب بداية كل شريحة بالجنيه. الشريحة تنتهي عند بداية التي بعدها، والأخيرة مفتوحة. تُرتَّب تلقائيًا.')
                    ->simple(TextInput::make('pounds')->integer()->minValue(0)->required()->suffix('جنيه'))
                    ->minItems(1)
                    ->reorderable(false)
                    ->addActionLabel('إضافة شريحة'),

                Repeater::make('start_window_rows')
                    ->label('مواعيد البدء')
                    ->schema([
                        // Stored on the lead, so an existing option keeps its
                        // key however its wording changes.
                        Hidden::make('key'),
                        TextInput::make('ar')->label('بالعربية')->required()->maxLength(80),
                        TextInput::make('en')->label('بالإنجليزية')->required()->maxLength(80),
                    ])
                    ->columns(2)
                    ->minItems(1)
                    ->addActionLabel('إضافة موعد'),
            ]),

            Section::make('رفع الملفات')
                ->description(app(FileScanner::class)->isAvailable()
                    ? 'كل ملف يُفحص من الفيروسات قبل حفظه.'
                    : 'تنبيه: الملفات لا تُفحص من الفيروسات على هذه الاستضافة. الصور يُعاد ترميزها فتفقد أي محتوى مخفي، أما ملفات PDF فتُحفظ كما أرسلها الزائر.')
                ->columns(2)
                ->schema([
                    Toggle::make('uploads_enabled')->label('السماح برفع الملفات')->live()->columnSpanFull(),

                    CheckboxList::make('upload_extensions')
                        ->label('الأنواع المسموحة')
                        ->options(array_combine(DraftFiles::TYPES, array_map(strtoupper(...), DraftFiles::TYPES)))
                        ->required(static fn (Get $get): bool => (bool) $get('uploads_enabled')),

                    TextInput::make('upload_max_mb')
                        ->label('أقصى حجم للملف')
                        ->numeric()
                        ->minValue(0.5)
                        ->maxValue(10)
                        ->required()
                        ->suffix('ميجابايت')
                        ->helperText('الاستضافة نفسها تقبل حتى '.DraftFiles::megabytes(DraftFiles::serverLimitKb()).' ميجابايت للملف، ويُطبَّق الأقل.'),
                ]),

            Section::make('الموافقة')->schema([
                TextInput::make('consent_policy_version')
                    ->label('إصدار سياسة الخصوصية')
                    ->required()
                    ->maxLength(40)
                    ->helperText('يُسجَّل مع موافقة كل عميل. غيّره كلما تغيّر نص السياسة.'),
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $settings = app(QuoteFormSettings::class);

        $data['budget_bands'] = array_map(
            static fn (int $piasters): int => intdiv($piasters, 100),
            $settings->budget_bands,
        );

        $data['start_window_rows'] = [];

        foreach ($settings->start_windows as $key => $label) {
            $data['start_window_rows'][] = [
                'key' => (string) $key,
                'ar' => $label,
                'en' => $settings->start_windows_en[$key] ?? '',
            ];
        }

        $data['upload_extensions'] = DraftFiles::normaliseTypes($settings->upload_extensions);
        $data['upload_max_mb'] = round($settings->upload_max_kb / 1024, 1);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $bands = array_values(array_unique(array_map(
            static fn (mixed $pounds): int => (int) $pounds * 100,
            (array) ($data['budget_bands'] ?? []),
        )));
        sort($bands);

        $arabic = [];
        $english = [];

        foreach ((array) ($data['start_window_rows'] ?? []) as $row) {
            // Prefixed so a random key can never be all digits, which PHP
            // would turn into an integer key.
            $key = ($row['key'] ?? '') ?: 'w'.Str::lower(Str::random(8));
            $arabic[$key] = trim((string) $row['ar']);
            $english[$key] = trim((string) $row['en']);
        }

        return [
            'uploads_enabled' => (bool) $data['uploads_enabled'],
            'upload_max_kb' => (int) round((float) $data['upload_max_mb'] * 1024),
            'upload_extensions' => array_values((array) $data['upload_extensions']),
            'budget_bands' => $bands,
            'start_windows' => $arabic,
            'start_windows_en' => $english,
            'require_email' => (bool) $data['require_email'],
            'require_size' => (bool) $data['require_size'],
            'consent_policy_version' => trim((string) $data['consent_policy_version']),
        ];
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ إعدادات النموذج';
    }
}
