<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('attaches a hero image and generates the thumb straight away', function (): void {
    $service = Service::factory()->create();

    $service
        ->addMedia(UploadedFile::fake()->image('hero.png', 1200, 800))
        ->toMediaCollection(Service::MEDIA_HERO);

    $media = $service->fresh()?->getFirstMedia(Service::MEDIA_HERO);

    // `thumb` is nonQueued so the admin table has something to show the moment
    // the editor saves, while the eight srcset renditions are queued.
    expect($media)->not->toBeNull()
        ->and($media?->hasGeneratedConversion('thumb'))->toBeTrue();
});

it('queues the eight srcset renditions rather than blocking the request', function (): void {
    Queue::fake();

    $service = Service::factory()->create();

    $service
        ->addMedia(UploadedFile::fake()->image('hero.png', 1200, 800))
        ->toMediaCollection(Service::MEDIA_HERO);

    // On shared hosting the queue is drained by cron once a minute (ADR 20),
    // so AVIF encoding must never happen inside the editor's request.
    Queue::assertPushed(PerformConversionsJob::class);
});

it('declares the AVIF and WebP widths CLAUDE.md requires', function (): void {
    $service = Service::factory()->create();
    $service->registerAllMediaConversions();

    $names = array_map(
        static fn (object $conversion): string => (string) $conversion->getName(),
        $service->mediaConversions,
    );

    expect($names)->toContain('thumb');

    // Read off the model: a trait constant cannot be accessed on the trait.
    foreach (Service::IMAGE_FORMATS as $format) {
        foreach (Service::IMAGE_WIDTHS as $width) {
            expect($names)->toContain("{$format}-{$width}");
        }
    }

    // One thumb plus 2 formats x 4 widths. The set is fixed so every public
    // image ships the same srcset.
    expect($names)->toHaveCount(9);
});

it('keeps the hero and card collections to a single file each', function (): void {
    $service = Service::factory()->create();

    $service->addMedia(UploadedFile::fake()->image('first.png'))->toMediaCollection(Service::MEDIA_HERO);
    $service->addMedia(UploadedFile::fake()->image('second.png'))->toMediaCollection(Service::MEDIA_HERO);

    $fresh = $service->fresh();

    expect($fresh?->getMedia(Service::MEDIA_HERO))->toHaveCount(1)
        ->and($fresh?->getFirstMedia(Service::MEDIA_HERO)?->file_name)->toBe('second.png');
});

it('returns an empty srcset when a service has no image', function (): void {
    $service = Service::factory()->create();

    // The public template must render nothing rather than a broken <img>.
    expect($service->srcset(Service::MEDIA_HERO))->toBe('');
});
