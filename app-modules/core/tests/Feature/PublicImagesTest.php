<?php

declare(strict_types=1);

use Finishing\Catalog\Filament\Resources\Pages\EditArea;
use Finishing\Catalog\Filament\Resources\Pages\EditService;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\GetHomeImages;
use Finishing\Core\Actions\MovePublicImages;
use Finishing\Core\Filament\Pages\HomepageSettingsPage;
use Finishing\Core\Models\SiteImage;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // As in production: the default disk is private.
    config(['filesystems.default' => 'local', 'filament.default_filesystem_disk' => 'local']);
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('uploads from the panel to the disk a visitor can read, with its description', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'paint', 'name' => ['ar' => 'دهانات', 'en' => 'Painting']]);

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm([
            'card' => [UploadedFile::fake()->image('wall.jpg', 900, 600)],
            'image_alt' => [Service::MEDIA_CARD => ['ar' => 'عامل يدهن حائطًا أبيض']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = $service->refresh()->getFirstMedia(Service::MEDIA_CARD);

    expect($media?->disk)->toBe('public')
        ->and($media?->conversions_disk)->toBe('public')
        ->and($media?->getCustomProperty('alt.ar'))->toBe('عامل يدهن حائطًا أبيض');
    Storage::disk('public')->assertExists((string) $media?->getPathRelativeToRoot());

    get('/services/paint')->assertSee('alt="عامل يدهن حائطًا أبيض"', false);
    // No English description yet: the English name, never the Arabic text.
    get('/en/services/paint')->assertSee('alt="Painting"', false)->assertDontSee('عامل يدهن');
});

it('describes the shared image with the cover, which no page draws', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'paint', 'name' => ['ar' => 'دهانات', 'en' => 'Painting']]);
    $service->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))
        ->withCustomProperties(['alt' => ['ar' => 'صالة بعد الدهان']])->toMediaCollection(Service::MEDIA_HERO);

    get('/services/paint')->assertSee('property="og:image:alt" content="صالة بعد الدهان"', false);
    get('/en/services/paint')->assertSee('og:image"', false)->assertDontSee('og:image:alt', false);
});

it('edits and clears the description of an image already there', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'maadi', 'name' => ['ar' => 'المعادي', 'en' => 'Maadi']]);
    $area->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))
        ->withCustomProperties(['alt' => ['ar' => 'شارع في المعادي']])->toMediaCollection(Area::MEDIA_COVER);

    Livewire::test(EditArea::class, ['record' => $area->getRouteKey()])
        ->assertFormSet(['image_alt.'.Area::MEDIA_COVER.'.ar' => 'شارع في المعادي'])
        ->fillForm(['image_alt' => [Area::MEDIA_COVER => ['ar' => 'عمارة على شارع 9', 'en' => 'A building on Road 9']]])
        ->call('save')->assertHasNoFormErrors();

    get('/areas/maadi')->assertSee('alt="عمارة على شارع 9"', false);
    get('/en/areas/maadi')->assertSee('alt="A building on Road 9"', false);

    Livewire::test(EditArea::class, ['record' => $area->getRouteKey()])
        ->fillForm(['image_alt' => [Area::MEDIA_COVER => ['ar' => null]]])
        ->call('save')->assertHasNoFormErrors();

    get('/areas/maadi')->assertSee('alt="المعادي"', false);
    expect($area->refresh()->getMedia(Area::MEDIA_COVER))->toHaveCount(1);
});

it('lays a small image over the service photograph only when there is one', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'kitchens', 'name' => ['ar' => 'مطابخ', 'en' => 'Kitchens']]);

    get('/services/kitchens')->assertSee('is-forest', false)->assertSee('is-sand', false);

    $service->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))->toMediaCollection(Service::MEDIA_CARD);

    get('/services/kitchens')->assertDontSee('is-sand', false);

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm([
            'detail' => [UploadedFile::fake()->image('handle.jpg', 900, 600)],
            'image_alt' => [Service::MEDIA_DETAIL => ['ar' => 'مقبض ضلفة مطبخ']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    get('/services/kitchens')->assertSee('alt="مقبض ضلفة مطبخ"', false)->assertDontSee('is-sand', false);
});

it('shows a phone the area photograph, but not the empty frame', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'maadi']);

    get('/areas/maadi')->assertSee('place-media hide-m', false);

    $area->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))->toMediaCollection(Area::MEDIA_COVER);

    get('/areas/maadi')->assertSee('class="place-media"', false)->assertDontSee('place-media hide-m', false);
});

it('puts the homepage images in the hero, and draws the brand frame for a missing one', function (): void {
    get('/')->assertOk()->assertSee('ph-brand is-forest', false)->assertDontSee('fetchpriority="high"', false);

    Livewire::test(HomepageSettingsPage::class)
        ->fillForm([
            'hero_main' => [UploadedFile::fake()->image('living.jpg', 1600, 1400)],
            'image_alt' => [SiteImage::HERO_MAIN => ['ar' => 'غرفة معيشة بأرضية خشب']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    get('/')->assertOk()
        ->assertSee('fetchpriority="high"', false)
        ->assertSee('alt="غرفة معيشة بأرضية خشب"', false)
        ->assertDontSee('ph-brand is-forest', false)
        ->assertSee('ph-brand is-sand', false);

    $images = app(GetHomeImages::class)->handle('en');

    // On the English page an undescribed image is decorative.
    expect($images->main->missing())->toBeFalse()
        ->and($images->main->alt)->toBeNull()
        ->and($images->side->missing())->toBeTrue();

    // Saving the page again keeps the image.
    Livewire::test(HomepageSettingsPage::class)->call('save')->assertHasNoFormErrors();
    expect(SiteImage::query()->firstOrFail()->getMedia(SiteImage::HERO_MAIN))->toHaveCount(1);
});

it('puts an image in the hero of the services index, and the brand frame without one', function (): void {
    get('/services')->assertOk()->assertSee('ph-brand is-forest', false);

    Livewire::test(HomepageSettingsPage::class)
        ->fillForm([
            'services_main' => [UploadedFile::fake()->image('hall.jpg', 1200, 1100)],
            'image_alt' => [SiteImage::SERVICES_MAIN => ['ar' => 'صالة بأرضية رخام']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    get('/services')->assertOk()
        ->assertSee('alt="صالة بأرضية رخام"', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertDontSee('ph-brand is-forest', false);

    // English has no description yet, and the homepage's own frames stay as they were.
    get('/en/services')->assertOk()->assertSee('fetchpriority="high"', false)->assertDontSee('صالة بأرضية رخام');
    get('/')->assertOk()->assertSee('ph-brand is-forest', false);
});

it('shows the shared stages image until a service has its own, and no frame without either', function (): void {
    $service = Service::factory()->published()->create([
        'slug' => 'kitchens',
        'body' => [['type' => 'stages', 'data' => ['items' => [['title' => ['ar' => 'معاينة', 'en' => 'Visit']]]]]],
    ]);
    $shared = 'alt="عمال في شقة"';

    get('/services/kitchens')->assertOk()->assertSee('id="stages"', false)->assertDontSee('ph v9', false);

    Livewire::test(HomepageSettingsPage::class)
        ->fillForm([
            'stages' => [UploadedFile::fake()->image('work.jpg', 900, 600)],
            'image_alt' => [SiteImage::STAGES => ['ar' => 'عمال في شقة']],
        ])
        ->call('save')->assertHasNoFormErrors();

    get('/services/kitchens')->assertSee($shared, false);

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm([
            'stages' => [UploadedFile::fake()->image('fit.jpg', 900, 600)],
            'image_alt' => [Service::MEDIA_STAGES => ['ar' => 'تركيب ضلفة مطبخ']],
        ])
        ->call('save')->assertHasNoFormErrors();

    get('/services/kitchens')->assertSee('alt="تركيب ضلفة مطبخ"', false)->assertDontSee($shared, false);
});

it('moves public images off the private disk and leaves customers\' files alone', function (): void {
    $service = Service::factory()->create();
    $media = $service->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))->toMediaCollection(Service::MEDIA_CARD, 'local');
    $private = Lead::factory()->create()->addMedia(UploadedFile::fake()->image('plan.jpg'))->toMediaCollection(Lead::ATTACHMENTS);

    $path = $media->getPathRelativeToRoot();
    $thumb = $media->getPathRelativeToRoot('thumb');
    Storage::disk('local')->assertExists([$path, $thumb]);

    expect(app(MovePublicImages::class)->handle())->toBe(1)
        ->and($media->refresh()->disk)->toBe('public')
        ->and($media->conversions_disk)->toBe('public')
        ->and($private->refresh()->disk)->toBe('local');

    Storage::disk('public')->assertExists([$path, $thumb]);
    Storage::disk('local')->assertMissing([$path, $thumb]);
    Storage::disk('local')->assertExists($private->getPathRelativeToRoot());

    expect(app(MovePublicImages::class)->handle())->toBe(0);
});
