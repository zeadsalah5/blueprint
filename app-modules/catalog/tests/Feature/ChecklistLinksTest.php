<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\GetServicePage;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Seo\CatalogLinkSource;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Pricing\Support\AuditorVisibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

function runChecklistLinks(string $direction): void
{
    /** @var Migration $migration */
    $migration = require dirname(__DIR__, 2).'/database/migrations/2026_12_31_000700_link_checklist_lines_to_their_services.php';

    /** @var callable(): void $run */
    $run = [$migration, $direction];
    $run();
}

/** @param  list<string>  $lines */
function apartmentWith(array $lines): Service
{
    return Service::factory()->published()->create(['slug' => 'apartment-finishing', 'body' => [
        ['type' => 'checklist', 'data' => ['items' => array_map(
            static fn (string $line): array => ['text' => ['ar' => $line, 'en' => 'Line']],
            $lines,
        )]],
    ]]);
}

it('links the lines that name another service, and undoes it', function (): void {
    Service::factory()->published()->create(['slug' => 'plumbing-works']);
    $apartment = apartmentWith(['تمديدات السباكة — تغذية وصرف.', 'المطابخ — حسب البنود.', 'الدهانات — وجهين.']);
    $before = $apartment->refresh()->body;

    runChecklistLinks('up');

    $page = app(GetServicePage::class)->handle($apartment->refresh(), 'ar');

    // Painting is on the list but not on this site, so its line stays plain.
    expect(array_column($page->checklist, 'serviceSlug'))->toBe(['plumbing-works', null, null])
        ->and($page->checklist[0]->title())->toBe('تمديدات السباكة')
        ->and($page->checklist[0]->rest())->toBe(' — تغذية وصرف.')
        ->and($page->showsAuditor)->toBeTrue();

    runChecklistLinks('down');

    expect($apartment->refresh()->body)->toBe($before);
});

it('drops the link while the other service is unpublished', function (): void {
    $plumbing = Service::factory()->published()->create(['slug' => 'plumbing-works']);
    $apartment = apartmentWith(['تمديدات السباكة — تغذية وصرف.']);
    runChecklistLinks('up');

    $isLinked = static fn (): bool => collect(app(CatalogLinkSource::class)->pairs())
        ->contains(static fn ($pair): bool => $pair->context === CatalogLinkSource::SERVICE_TO_SERVICE);

    get('/services/apartment-finishing')->assertOk()->assertSee('/services/plumbing-works">تمديدات السباكة</a> — تغذية وصرف.', false);
    expect($isLinked())->toBeTrue();

    $plumbing->delete();

    expect(app(GetServicePage::class)->handle($apartment->refresh(), 'ar')->checklist[0]->serviceSlug)->toBeNull()
        ->and($isLinked())->toBeFalse();
});

it('offers the auditor only where the editor asked and while it is public', function (): void {
    apartmentWith(['بند']);
    runChecklistLinks('up');
    $sentence = __('auditor.hD');

    Feature::for(null)->deactivate(AuditorVisibility::FEATURE);
    get('/services/apartment-finishing')->assertOk()->assertDontSee($sentence);

    Feature::for(null)->activate(AuditorVisibility::FEATURE);
    get('/services/apartment-finishing')->assertOk()->assertSee($sentence);
});

it('dials the number from anywhere and names WhatsApp in one word on the phone bar', function (): void {
    $company = app(CompanySettings::class);
    $company->phones = ['01000000000'];
    $company->whatsapp = '01000000000';
    $company->save();

    get('/')->assertOk()
        ->assertSee('href="tel:+201000000000"', false)
        ->assertDontSee('href="tel:0', false)
        ->assertSee('aria-label="'.__('ctaWa').'"', false);
});
