<?php

declare(strict_types=1);

use Finishing\Analytics\Settings\AnalyticsSettings;
use Finishing\Analytics\Support\Conversion;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $category = ServiceCategory::factory()->published()->create();

    Service::factory()->published()->create([
        'slug' => 'apartment-finishing',
        'service_category_id' => $category->id,
    ]);

    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function leadPost(array $overrides = []): array
{
    return array_merge([
        'form' => 'quick',
        'name' => 'سيد التجريبي',
        'phone' => '01012345678',
        'service' => 'apartment-finishing',
        'area' => 'maadi',
        'consent' => '1',
    ], $overrides);
}

function withContainer(string $id = 'GTM-TEST123'): void
{
    $settings = app(AnalyticsSettings::class);
    $settings->gtm_container_id = $id;
    $settings->save();
}

it('renders no measurement at all while no container is configured', function (): void {
    expect(trim((string) app(AnalyticsSettings::class)->gtm_container_id))->toBe('');

    $page = get('/')->assertOk()->content();

    // Not a placeholder, not an empty dataLayer, not a request to Google. A
    // tag pointing nowhere reads as configured, which is worse than none.
    expect($page)->not->toContain('googletagmanager.com')
        ->and($page)->not->toContain('dataLayer');
});

it('renders the container once the owner enters one', function (): void {
    withContainer();

    $page = get('/')->assertOk()->content();

    expect($page)->toContain('googletagmanager.com/gtm.js')
        ->and($page)->toContain('GTM-TEST123');
});

it('fires generate_lead on the thank-you page, after the lead is committed', function (): void {
    withContainer();

    $response = post('/leads', leadPost());
    $lead = Lead::query()->latest('id')->firstOrFail();

    $page = get((string) $response->headers->get('location'))->assertOk()->content();

    // The row exists by the time the event is on the page, which is the whole
    // reason it hangs off the domain event rather than a click.
    expect($page)->toContain('generate_lead')
        ->and($page)->toContain($lead->reference);
});

it('does not fire generate_lead on an ordinary page', function (): void {
    withContainer();

    expect(get('/')->assertOk()->content())->not->toContain('generate_lead');
});

it('fires it once, so a refresh does not count a second conversion', function (): void {
    withContainer();

    $response = post('/leads', leadPost());
    $thankYou = (string) $response->headers->get('location');

    expect(get($thankYou)->assertOk()->content())->toContain('generate_lead');

    // A flash lasts one request: an event pushed twice is a lead counted
    // twice, and refreshing a thank-you page must not invent one.
    expect(get($thankYou)->assertOk()->content())->not->toContain('generate_lead');
});

it('counts nothing when the owner has switched conversions off', function (): void {
    withContainer();

    $settings = app(AnalyticsSettings::class);
    $settings->track_conversions = false;
    $settings->save();

    $response = post('/leads', leadPost());

    expect(get((string) $response->headers->get('location'))->assertOk()->content())
        ->not->toContain('generate_lead');
});

it('does not count a lead that staff typed in from a phone call', function (): void {
    withContainer();

    // Not a website conversion: counting it would inflate the funnel against
    // the traffic that actually earned it.
    app(SubmitLead::class)->handle(new LeadSubmission(
        name: 'عميل تليفون',
        phone: '01099998888',
        source: LeadSource::Phone,
        consented: true,
    ));

    expect(Conversion::pending())->toBeNull();
});

it('carries no personal data in the conversion payload', function (): void {
    withContainer();

    app(SubmitLead::class)->handle(new LeadSubmission(
        name: 'سيد الخصوصية',
        phone: '01055556666',
        email: 'private@example.test',
        source: LeadSource::Quote,
        consented: true,
    ));

    $payload = Conversion::pending();

    expect($payload)->not->toBeNull();

    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);

    // GA4 forbids it, and the company gets nothing from it that the panel
    // does not already hold.
    expect($encoded)->not->toContain('سيد الخصوصية')
        ->and($encoded)->not->toContain('01055556666')
        ->and($encoded)->not->toContain('private@example.test');
});
