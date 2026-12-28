<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Filament\Pages\HomepageSettingsPage;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/** @param array<string, array<string, string>> $texts */
function wordPromises(array $texts): void
{
    app(HomepageSettings::class)->fill($texts)->save();
}

beforeEach(function (): void {
    Service::factory()->published()->create(['slug' => 'paint']);
    Area::factory()->active()->create(['slug' => 'maadi']);
});

it('starts with the wording that was in the templates', function (): void {
    $title = 'اطلب عرض سعر مجاني';
    $text = 'اترك بياناتك وسيتواصل معك مسؤول المشروعات خلال يوم عمل.';

    $this->get('/services')->assertOk()->assertSee($title)->assertSee($text);
    $this->get('/services/paint')->assertOk()->assertSee($title)->assertSee($text);
    $this->get('/areas')->assertOk()->assertSee($text);
    $this->get('/areas/maadi')->assertOk()->assertSee($text);
    $this->get('/')->assertOk()->assertSee('ملقتش إجابتك؟ كلّمنا مباشرة وهنرد عليك.');
    $this->get('/contact')->assertOk()->assertSee('يرد عليك فريقنا لمناقشة طلبك');
    $this->get('/en/services')->assertOk()->assertSee('Request a free quote');
});

it('shows the wording the owner saves', function (): void {
    wordPromises([
        'quote_title' => ['ar' => 'عنوان الطلب', 'en' => ''],
        'quote_text' => ['ar' => 'نص الطلب', 'en' => ''],
        'faq_text' => ['ar' => 'نص الأسئلة', 'en' => ''],
        'contact_text' => ['ar' => 'نص التواصل', 'en' => ''],
    ]);

    $this->get('/services/paint')->assertSee('عنوان الطلب')->assertSee('نص الطلب');
    $this->get('/areas/maadi')->assertSee('نص الطلب');
    $this->get('/')->assertSee('نص الأسئلة');

    expect($this->get('/contact')->getContent())
        ->toContain('<meta name="description" content="نص التواصل"')
        ->toContain('<p class="t-lead">نص التواصل</p>');

    // A promise left out of the English page is left out, not shown in Arabic.
    $this->get('/en/services')->assertOk()->assertDontSee('عنوان الطلب')->assertDontSee('نص الطلب');
});

it('drops an empty promise and keeps the form', function (): void {
    $empty = ['ar' => '', 'en' => ''];
    wordPromises(['quote_title' => $empty, 'quote_text' => $empty, 'faq_text' => $empty, 'contact_text' => $empty]);

    foreach (['/services', '/services/paint', '/areas', '/areas/maadi', '/contact'] as $path) {
        $html = (string) $this->get($path)->assertOk()->getContent();

        expect($html)->toContain('name="phone"')
            ->not->toContain('<p class="t-lead"></p>')
            ->not->toContain('<h2 class="t-h2"></h2>')
            ->not->toContain('خلال يوم عمل')
            ->not->toContain('اطلب عرض سعر مجاني')
            ->not->toContain('يرد عليك فريقنا');
    }

    expect($this->get('/contact')->getContent())->not->toContain('<meta name="description" content=""');
    $this->get('/')->assertOk()->assertDontSee('ملقتش إجابتك؟');
});

it('drops the promises that were already editable once they are cleared', function (): void {
    $settings = app(HomepageSettings::class);
    $settings->hero_caption = ['ar' => '', 'en' => ''];
    $settings->process_steps = [
        ['title_ar' => 'التسليم', 'title_en' => 'Handover', 'text_ar' => '', 'text_en' => ''],
    ];
    $settings->save();

    $this->get('/')->assertOk()
        ->assertSee('التسليم')
        ->assertDontSee('hm-cap', false)
        ->assertDontSee('مستوى بريميوم')
        ->assertDontSee('تسليم المفتاح والضمان')
        ->assertDontSee('جدول زمني ومتابعة يومية');
});

it('saves the promises from the panel, empty ones included', function (): void {
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(User::factory()->role(StaffRole::Admin)->create());

    Livewire::test(HomepageSettingsPage::class)
        ->fillForm(['quote_title' => ['ar' => 'عنوان جديد'], 'quote_text' => ['ar' => null, 'en' => null]])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = app(HomepageSettings::class);
    $saved->refresh();

    expect($saved->quoteTitle('ar'))->toBe('عنوان جديد')
        ->and($saved->quoteText('ar'))->toBeNull()
        ->and($saved->quoteText('en'))->toBeNull()
        ->and($saved->faqText('ar'))->not->toBeNull();
});
