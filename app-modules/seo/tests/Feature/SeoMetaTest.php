<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Service;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Seo\Actions\AllowIndexing;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Models\SeoMeta;
use Finishing\Seo\Support\Robots;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $company = app(CompanySettings::class);
    $company->name = ['ar' => 'شركة التشطيبات', 'en' => 'The Finishing Company'];
    $company->save();
});

it('falls back to the record when the editor wrote no override', function (): void {
    $service = Service::factory()->published()->create([
        'name' => ['ar' => 'تشطيب شقق', 'en' => 'Apartment finishing'],
        'summary' => ['ar' => 'ملخص الخدمة بالعربية.', 'en' => 'The service summary.'],
    ]);

    $seo = app(BuildSeoData::class)->handle(SeoPageContext::forRecord($service));

    expect($seo->title)->toBe('تشطيب شقق — شركة التشطيبات')
        ->and($seo->description)->toBe('ملخص الخدمة بالعربية.');
});

it('prefers the override over the record', function (): void {
    $service = Service::factory()->published()->create(['name' => ['ar' => 'تشطيب شقق', 'en' => 'Apartment finishing']]);

    $service->seoMeta()->fill([
        'title' => ['ar' => 'أفضل شركة تشطيب شقق في القاهرة', 'en' => ''],
        'description' => ['ar' => 'وصف كتبه المحرر.', 'en' => ''],
    ])->save();

    $seo = app(BuildSeoData::class)->handle(SeoPageContext::forRecord($service->refresh()));

    expect($seo->title)->toStartWith('أفضل شركة تشطيب شقق في القاهرة')
        ->and($seo->description)->toBe('وصف كتبه المحرر.');
});

it('appends the company name once, never twice', function (): void {
    $service = Service::factory()->published()->create();
    $service->seoMeta()->fill(['title' => ['ar' => 'تشطيب شقق مع شركة التشطيبات']])->save();

    $seo = app(BuildSeoData::class)->handle(SeoPageContext::forRecord($service->refresh()));

    expect(substr_count($seo->title, 'شركة التشطيبات'))->toBe(1);
});

it('omits the description rather than padding it', function (): void {
    // A service with no summary has nothing honest to say in 160 characters.
    $service = Service::factory()->published()->create(['summary' => ['ar' => '', 'en' => '']]);

    $seo = app(BuildSeoData::class)->handle(SeoPageContext::forRecord($service));

    expect($seo->description)->toBeNull();
});

it('cuts a long description on a word boundary', function (): void {
    $service = Service::factory()->published()->create([
        'summary' => ['ar' => str_repeat('كلمة ', 80), 'en' => ''],
    ]);

    $seo = app(BuildSeoData::class)->handle(SeoPageContext::forRecord($service));

    expect(mb_strlen((string) $seo->description))->toBeLessThanOrEqual(160)
        ->and($seo->description)->toEndWith('…');
});

it('noindexes a draft and publishes no alternates for it', function (): void {
    app(AllowIndexing::class)->handle(true);
    $draft = Service::factory()->create();

    $seo = app(BuildSeoData::class)->handle(SeoPageContext::forRecord(
        $draft,
        alternates: ['ar' => 'https://x.test/a', 'en' => 'https://x.test/en/a'],
    ));

    expect($seo->robots)->toBe(Robots::NOINDEX)
        ->and($seo->isIndexable())->toBeFalse()
        // Advertising alternates of a page a crawler was just told to skip
        // only invites it back to the other copies.
        ->and($seo->alternates)->toBe([]);
});

it('keeps one seo row per record and drops it with a hard delete', function (): void {
    $service = Service::factory()->create();

    $service->seoMeta();
    $service->refresh()->seoMeta();

    expect(SeoMeta::query()->count())->toBe(1);

    $service->delete();
    expect(SeoMeta::query()->count())->toBe(1, 'a soft delete keeps the meta so a restore brings it back');

    $service->forceDelete();
    expect(SeoMeta::query()->count())->toBe(0);
});
