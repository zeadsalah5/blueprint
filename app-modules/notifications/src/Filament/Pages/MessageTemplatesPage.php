<?php

declare(strict_types=1);

namespace Finishing\Notifications\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Actions\ResetTemplate;
use Finishing\Notifications\Actions\SaveTemplate;
use Finishing\Notifications\Actions\SwitchCustomerMessages;
use Finishing\Notifications\Data\MessageText;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\NotificationFeature;
use Finishing\Notifications\Exceptions\TemplateRefused;
use Finishing\Notifications\Models\NotificationTemplate;
use Finishing\Notifications\Support\MessagePreview;
use Finishing\Notifications\Support\TemplateBook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * The words of every email a customer gets.
 *
 * @property-read Schema $form
 */
class MessageTemplatesPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'الإعدادات';

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'message-templates';

    protected static ?string $title = 'قوالب الرسايل';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin);
    }

    public function mount(): void
    {
        $this->load(MessageKind::LeadReceived, 'ar');
    }

    public function form(Schema $schema): Schema
    {
        $reload = function (): void {
            $this->load($this->kind(), $this->language());
        };

        return $schema->statePath('data')->components([
            Section::make()->schema([
                Grid::make(2)->schema([
                    Select::make('kind')->label('الرسالة')->options(MessageKind::options())->required()->selectablePlaceholder(false)->live()->afterStateUpdated($reload),
                    Select::make('locale')->label('اللغة')->options(['ar' => 'عربي', 'en' => 'English'])->required()->selectablePlaceholder(false)->live()->afterStateUpdated($reload)
                        ->helperText('العميل بتوصله الرسالة باللغة اللي فتح بيها الموقع. بوابة العميل عربي.'),
                ]),
                TextInput::make('subject')->label('عنوان الإيميل')->required()->maxLength(150)->extraInputAttributes($this->direction(...)),
                Textarea::make('body')->label('الرسالة')->required()->maxLength(3000)->rows(8)->extraInputAttributes($this->direction(...))
                    ->helperText('سيب سطر فاضي بين كل فقرة والتانية. الكلام بيتبعت زي ما هو، من غير تنسيق.'),
                Textarea::make('note')->label('كلام تحت الزرار')->maxLength(1000)->rows(3)->extraInputAttributes($this->direction(...)),
                TextEntry::make('words')->label('كلمات بتتبدل لوحدها')
                    ->state(fn (): HtmlString => $this->words()),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([
                Actions::make([
                    Action::make('save')->label('حفظ')->submit('save'),
                    Action::make('preview')->label('معاينة')->color('gray')->modalHeading('الرسالة زي ما هتوصل')
                        ->modalContent(fn (): View => view('filament.message-preview', ['html' => MessagePreview::html($this->kind(), $this->language(), $this->text())]))
                        ->modalSubmitAction(false)->modalCancelActionLabel('قفل'),
                    Action::make('reset')->label('رجّع النص الأصلي')->color('gray')->requiresConfirmation()
                        ->visible(fn (): bool => NotificationTemplate::query()->where('kind', $this->kind())->where('locale', $this->language())->exists())
                        ->action(function (ResetTemplate $reset): void {
                            $reset->handle($this->kind(), $this->language());
                            $this->load($this->kind(), $this->language());
                            Notification::make()->success()->title('رجع النص الأصلي')->send();
                        }),
                ]),
            ]),
        ]);
    }

    public function save(SaveTemplate $save): void
    {
        $this->form->getState();

        try {
            $save->handle($this->kind(), $this->language(), $this->text());
            Notification::make()->success()->title('اتحفظ. الرسايل الجاية هتتبعت بالنص ده.')->send();
        } catch (TemplateRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
        }
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        $on = static fn (): bool => NotificationFeature::CustomerMessages->isOn();

        return [
            Action::make('switch')
                ->label(static fn (): string => $on() ? 'قفل الرسايل الجديدة' : 'فتح الرسايل الجديدة')
                ->color(static fn (): string => $on() ? 'danger' : 'primary')
                ->requiresConfirmation()
                ->modalDescription('«استلمنا طلبك» و«تقرير الموقع اليومي»، وقايمة الإشعارات في بوابة العميل. باقي الرسايل شغالة في الحالتين.')
                ->action(static function (SwitchCustomerMessages $switch) use ($on): void {
                    $switch->handle(! $on());
                    Notification::make()->success()->title($on() ? 'اتفتحت' : 'اتقفلت')->send();
                }),
        ];
    }

    private function load(MessageKind $kind, string $locale): void
    {
        $text = app(TemplateBook::class)->current($kind, $locale);
        $this->form->fill(['kind' => $kind->value, 'locale' => $locale, 'subject' => $text->subject, 'body' => $text->body, 'note' => $text->note]);
    }

    private function kind(): MessageKind
    {
        $kind = $this->data['kind'] ?? null;

        return $kind instanceof MessageKind ? $kind : MessageKind::tryFrom((string) $kind) ?? MessageKind::LeadReceived;
    }

    private function language(): string
    {
        return ($this->data['locale'] ?? 'ar') === 'en' ? 'en' : 'ar';
    }

    private function text(): MessageText
    {
        $note = trim((string) ($this->data['note'] ?? ''));

        return new MessageText(trim((string) ($this->data['subject'] ?? '')), trim((string) ($this->data['body'] ?? '')), $note === '' ? null : $note);
    }

    /** @return array<string, string> */
    private function direction(): array
    {
        return ['dir' => $this->language() === 'en' ? 'ltr' : 'rtl'];
    }

    private function words(): HtmlString
    {
        $required = app(TemplateBook::class)->required($this->kind());
        $lines = [];

        foreach ($this->kind()->words() as $name => [$about]) {
            $lines[] = '<bdi dir="ltr"><code>{'.$name.'}</code></bdi> — '.e($about).(in_array($name, $required, true) ? ' (لازم يفضل موجود)' : '');
        }

        return new HtmlString(implode('<br>', $lines));
    }
}
