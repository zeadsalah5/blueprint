<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Crm\Livewire\QuoteWizard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Everything between the band's opening tag and the end of that section. */
function serviceBand(string $html, string $slug): string
{
    $start = strpos($html, 'id="group-'.$slug.'"');
    expect($start)->not->toBeFalse();

    return substr($html, (int) $start, (int) strpos($html, '</section>', (int) $start) - (int) $start);
}

it('shows every process step on the services index', function (): void {
    ServiceCategory::factory()->published()->has(Service::factory()->published())->create();
    $steps = app(HomepageSettings::class)->processSteps('ar');

    $html = (string) $this->get('/services')->assertOk()->getContent();

    expect(count($steps))->toBeGreaterThan(4)
        ->and(substr_count($html, 'class="proc-i"'))->toBe(count($steps));
});

it('gives a band of three services three columns, and leaves other counts alone', function (int $services, string $columns): void {
    ServiceCategory::factory()->published()
        ->has(Service::factory()->published()->count($services))
        ->create(['slug' => 'full-finishing']);

    $html = (string) $this->get('/services')->assertOk()->getContent();

    expect(serviceBand($html, 'full-finishing'))->toContain('class="g '.$columns.'"');
})->with([[2, 'g2'], [3, 'g3'], [4, 'g2']]);

it('keeps the gap above the send button in a two-column form', function (): void {
    $html = (string) $this->get('/services')->assertOk()->getContent();

    // A second style attribute on one tag is dropped by the browser.
    expect($html)->toContain('style="gap: 14px; grid-column: 1 / -1"')
        ->and(preg_match('/<[^>]*\sstyle="[^"]*"[^>]*\sstyle="/', $html))->toBe(0);
});

it('leaves the contact bar off the quote page only', function (): void {
    $company = app(CompanySettings::class);
    $company->phones = ['01000000000'];
    $company->save();

    $this->get('/services')->assertOk()->assertSee('<nav class="fab"', false);
    $this->get('/quote')->assertOk()->assertDontSee('<nav class="fab"', false);
});

it('names the current wizard step beside its number', function (): void {
    Livewire::test(QuoteWizard::class)->assertSeeHtml('class="wz-now"');
});
