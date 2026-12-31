<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\MeasureImage;
use Finishing\Core\Models\SiteImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

function addTestImage(Service|Area|SiteImage $record, string $collection, int $width, int $height): Media
{
    return $record->addMedia(UploadedFile::fake()->image("photo-{$width}.jpg", $width, $height))
        ->withCustomProperties(['alt' => ['ar' => 'صالة', 'en' => 'A living room']])
        ->toMediaCollection($collection, 'public');
}

it('makes no copy of a small image larger than the image itself', function (): void {
    $service = Service::factory()->published()->create();
    $media = addTestImage($service, Service::MEDIA_CARD, 736, 1104)->refresh();

    expect($media->getCustomProperty('width'))->toBe(736)
        ->and($media->getCustomProperty('alt.ar'))->toBe('صالة')
        ->and($media->hasGeneratedConversion('webp-400'))->toBeTrue()
        ->and($media->hasGeneratedConversion('webp-800'))->toBeTrue()
        ->and($media->hasGeneratedConversion('webp-1200'))->toBeFalse()
        ->and(getimagesize($media->getPath('webp-800'))[0] ?? null)->toBe(736);

    // The browser is told the real width, so it does not ask for more.
    $srcset = $service->refresh()->srcset(Service::MEDIA_CARD);
    expect($srcset)->toContain(' 400w', ' 736w')
        ->and($srcset)->not->toContain('800w', '1200w');
});

it('stops offering the enlarged copies an older image already has', function (): void {
    Queue::fake();
    $service = Service::factory()->published()->create();
    $media = addTestImage($service, Service::MEDIA_CARD, 1000, 700);
    $media->forgetCustomProperty('width')->forgetCustomProperty('height');
    $media->generated_conversions = ['webp-400' => true, 'webp-800' => true, 'webp-1200' => true, 'webp-1600' => true];
    $media->saveQuietly();

    expect($service->refresh()->srcset(Service::MEDIA_CARD))->toContain(' 1600w');

    expect(app(MeasureImage::class)->handle($media))->toBeTrue();

    $srcset = $service->refresh()->srcset(Service::MEDIA_CARD);
    expect($srcset)->toContain(' 800w', ' 1000w')
        ->and($srcset)->not->toContain('1600w');
});

it('leaves a file it cannot read as it was', function (): void {
    Queue::fake();
    $media = addTestImage(Service::factory()->create(), Service::MEDIA_CARD, 900, 600);
    Storage::disk('public')->delete($media->getPathRelativeToRoot());

    expect(app(MeasureImage::class)->handle($media))->toBeFalse();
});

it('shares a landscape crop of a portrait image', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'kitchens']);
    $media = addTestImage($service, Service::MEDIA_HERO, 736, 1104)->refresh();

    expect(array_slice((array) getimagesize($media->getPath('share')), 0, 2))->toBe([736, 386]);
    get('/services/kitchens')->assertSee('og:image" content="'.$media->getFullUrl('share').'"', false);
});

it('gives a page with no image of its own the homepage picture', function (): void {
    $home = SiteImage::query()->create(['key' => SiteImage::HOMEPAGE]);
    $media = addTestImage($home, SiteImage::HERO_MAIN, 700, 600)->refresh();
    Area::factory()->active()->create(['slug' => 'maadi']);

    foreach (['/', '/services', '/areas/maadi'] as $page) {
        get($page)->assertOk()
            ->assertSee('og:image" content="'.$media->getFullUrl('share').'"', false)
            ->assertSee('og:image:alt" content="صالة"', false);
    }
});

it('says how wide each frame is drawn', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'kitchens']);
    addTestImage($service, Service::MEDIA_CARD, 400, 500);
    // Twice as flat as its 1.6 frame, so it is drawn twice as wide.
    addTestImage($service, Service::MEDIA_DETAIL, 640, 200);

    get('/services/kitchens')
        ->assertSee('sizes="(max-width: 760px) 100vw, 596px"', false)
        ->assertSee('sizes="(max-width: 760px) 100vw, 440px"', false);
});
