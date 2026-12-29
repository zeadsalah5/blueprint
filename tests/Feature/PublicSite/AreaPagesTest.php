<?php

declare(strict_types=1);

use Finishing\Catalog\Filament\Resources\Pages\EditArea;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Models\Faq;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function cairoWithDistrict(): array
{
    $cairo = Area::factory()->active()->create([
        'name' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
        'slug' => 'cairo',
    ]);

    $maadi = Area::factory()->active()->childOf($cairo)->create([
        'name' => ['ar' => 'المعادي', 'en' => 'Maadi'],
        'slug' => 'maadi',
    ]);

    return [$cairo, $maadi];
}

it('renders the areas index in both locales with one H1', function (string $path): void {
    cairoWithDistrict();

    $response = $this->get($path);

    $response->assertOk();

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
})->with(['/areas', '/en/areas']);

it('lists only active areas', function (): void {
    [$cairo] = cairoWithDistrict();

    Area::factory()->childOf($cairo)->create([
        'name' => ['ar' => 'منطقة مغلقة', 'en' => 'Closed area'],
        'slug' => 'closed-area',
    ]);

    $this->get('/areas')
        ->assertOk()
        ->assertSee('المعادي', false)
        ->assertDontSee('منطقة مغلقة', false);
});

it('drops a region with no active area beneath it', function (): void {
    Area::factory()->active()->create([
        'name' => ['ar' => 'محافظة بلا تغطية', 'en' => 'Uncovered governorate'],
        'slug' => 'uncovered',
    ]);

    $this->get('/areas')->assertOk()->assertDontSee('محافظة بلا تغطية', false);
});

it('renders an area page in both locales', function (): void {
    cairoWithDistrict();

    $this->get('/areas/maadi')->assertOk()->assertSee('المعادي', false);
    $this->get('/en/areas/maadi')->assertOk()->assertSee('Maadi', false);
});

it('follows the work through to the handover it promises', function (): void {
    cairoWithDistrict();

    $this->get('/areas/maadi')->assertSee('من أول مكالمة حتى التسليم', false)
        ->assertSee('فحص الجودة', false)
        ->assertSee('التسليم النهائي', false);
});

it('puts the governorate in the breadcrumb and the glance strip', function (): void {
    cairoWithDistrict();

    $this->get('/areas/maadi')
        ->assertOk()
        ->assertSee(__('areaDetail.glRegion'), false)
        ->assertSee('القاهرة', false);
});

it('lists the services switched on here before the ones on request', function (): void {
    [, $maadi] = cairoWithDistrict();

    $category = ServiceCategory::factory()->published()->create();

    $on = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'name' => ['ar' => 'خدمة مفعّلة', 'en' => 'Active service'],
    ]);

    $off = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'name' => ['ar' => 'خدمة حسب الطلب', 'en' => 'On request service'],
    ]);

    $maadi->services()->attach([$on->id => ['is_active' => true], $off->id => ['is_active' => false]]);

    $content = $this->get('/areas/maadi')->assertOk()->getContent();

    expect(strpos($content, 'خدمة مفعّلة'))->toBeLessThan(strpos($content, 'خدمة حسب الطلب'))
        ->and($content)->toContain(__('areaDetail.onReq'));
});

it('renders the local notes and FAQ only when the editor wrote them', function (): void {
    [, $maadi] = cairoWithDistrict();

    $this->get('/areas/maadi')->assertOk()->assertDontSee(__('areaDetail.notesT'), false);

    $maadi->notes = [[
        'icon' => 'clock',
        'title_ar' => 'مواعيد الدخول',
        'title_en' => 'Access hours',
        'text_ar' => 'يحددها الكمبوند.',
        'text_en' => 'Set by the compound.',
    ]];
    $maadi->save();

    // Questions are shared rows now, attached to the area rather than stored
    // on it, so the same one can also answer for a service or an article.
    $maadi->faqs()->attach(
        Faq::query()->create([
            'question' => ['ar' => 'هل تعملون هنا؟', 'en' => 'Do you work here?'],
            'answer' => ['ar' => 'نعم.', 'en' => 'Yes.'],
        ])->id,
        ['sort' => 0],
    );

    $this->get('/areas/maadi')
        ->assertOk()
        ->assertSee(__('areaDetail.notesT'), false)
        ->assertSee('مواعيد الدخول', false)
        ->assertSee('هل تعملون هنا؟', false);
});

it('offers the nearby areas of the same governorate and not the area itself', function (): void {
    [$cairo, $maadi] = cairoWithDistrict();

    Area::factory()->active()->childOf($cairo)->create([
        'name' => ['ar' => 'مدينة نصر', 'en' => 'Nasr City'],
        'slug' => 'nasr-city',
    ]);

    $content = $this->get('/areas/maadi')->assertOk()->getContent();

    expect($content)->toContain('مدينة نصر')
        ->and($content)->toContain(__('areaDetail.nbT'));
});

it('keeps one sentence in the hero and moves the rest to its own section', function (): void {
    [, $maadi] = cairoWithDistrict();
    $maadi->update(['intro' => ['ar' => "جملة الواجهة. باقي الفقرة 2.5 متر.\nفقرة تانية.\n\nفقرة تالتة."]]);

    $html = $this->get('/areas/maadi')->assertOk()->getContent();
    $hero = substr($html, (int) strpos($html, 'place-hero'), (int) strpos($html, '</section>') - (int) strpos($html, 'place-hero'));

    expect($hero)->toContain('جملة الواجهة.')->not->toContain('باقي الفقرة')
        ->and($html)->toMatch('/<p[^>]*>باقي الفقرة 2\.5 متر\.<\/p>/u')
        ->toMatch('/<p[^>]*>فقرة تانية\.<\/p>/u')
        ->toMatch('/<p[^>]*>فقرة تالتة\.<\/p>/u')
        ->toContain('<meta name="description" content="جملة الواجهة. باقي الفقرة');
});

it('uses the plain heading over the introduction until the editor writes one in that language', function (): void {
    [, $maadi] = cairoWithDistrict();
    $maadi->update(['intro' => ['ar' => "الأولى.\n\nالثانية.", 'en' => "First.\n\nSecond."]]);

    $this->get('/areas/maadi')->assertOk()->assertSee('الثانية.')->assertSee('>'.__('areaDetail.inE').'</h2>', false);

    $maadi->update(['intro_heading' => ['ar' => 'عنوان كتبه المحرر']]);

    $this->get('/areas/maadi')->assertOk()->assertSee('عنوان كتبه المحرر</h2>', false)->assertSee(__('areaDetail.inE'));
    $this->get('/en/areas/maadi')->assertOk()->assertSee('Second.')->assertDontSee('عنوان كتبه المحرر');
});

it('shows no questions and no FAQ schema on an area that has none of its own', function (): void {
    cairoWithDistrict();
    $shared = app(HomepageSettings::class)->faqs('ar');
    expect($shared)->not->toBeEmpty();

    $this->get('/areas/maadi')->assertOk()
        ->assertDontSee($shared[0]->question)
        ->assertDontSee('FAQPage', false)
        ->assertDontSee(__('faqTitleS'));
});

it('saves the introduction heading from the admin form', function (): void {
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    $this->actingAs(User::factory()->role(StaffRole::Admin)->create());
    [, $maadi] = cairoWithDistrict();

    Livewire::test(EditArea::class, ['record' => $maadi->getRouteKey()])
        ->fillForm(['intro_heading' => ['ar' => 'عنوان كتبه المحرر']])
        ->call('save')->assertHasNoFormErrors();

    expect($maadi->refresh()->getTranslation('intro_heading', 'ar'))->toBe('عنوان كتبه المحرر');
});

it('saves the local notes from the admin form, keeps them on a later save, and clears them', function (): void {
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    $this->actingAs(User::factory()->role(StaffRole::Admin)->create());
    [, $maadi] = cairoWithDistrict();
    $edit = static fn () => Livewire::test(EditArea::class, ['record' => $maadi->getRouteKey()]);

    $edit()->fillForm(['notes' => [
        ['icon' => 'clock', 'title_ar' => 'مواعيد الدخول', 'text_ar' => 'يحددها الكمبوند.'],
    ]])->call('save')->assertHasNoFormErrors();
    $this->get('/areas/maadi')->assertOk()->assertSee('مواعيد الدخول')->assertSee('يحددها الكمبوند.');

    $edit()->fillForm(['sort' => 7])->call('save')->assertHasNoFormErrors();
    expect($maadi->refresh()->localNotes('ar'))->toHaveCount(1);

    $edit()->fillForm(['notes' => []])->call('save')->assertHasNoFormErrors();
    expect($maadi->refresh()->localNotes('ar'))->toBe([]);
});
