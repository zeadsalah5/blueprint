<?php

declare(strict_types=1);

use App\Http\Requests\StoreLeadRequest;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    RateLimiter::clear('');

    // The selects only offer what the public site offers, so the fixtures
    // have to satisfy the same gates the real pages do: a published category
    // for the service to sit under, and a governorate for the district to
    // hang off, because the region list walks a root's descendants.
    $category = ServiceCategory::factory()->published()->create();

    $this->service = Service::factory()->published()->create([
        'slug' => 'apartment-finishing',
        'service_category_id' => $category->id,
    ]);

    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    $this->area = Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);
});

/** @return array<string, mixed> */
function validPost(array $overrides = []): array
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

it('renders a form that can actually submit', function (): void {
    $page = get('/')->assertOk()->content();

    // The audit found a form with no action, no method and no submit button,
    // which silently dropped every enquiry. It must never go back.
    expect($page)
        ->toContain('action="'.lroute('leads.store').'"')
        ->toContain('name="_token"')
        ->toContain('type="submit"')
        ->toContain('name="consent"')
        ->toContain('name="phone"');
});

it('stores a lead and redirects to the signed thank-you page', function (): void {
    $response = post('/leads', validPost());

    $lead = Lead::query()->latest('id')->firstOrFail();

    $response->assertRedirect();
    expect($response->headers->get('location'))
        ->toContain('/thank-you')
        ->toContain('signature=')
        ->toContain($lead->ulid);

    expect($lead->name)->toBe('سيد التجريبي')
        ->and($lead->phone)->toBe('01012345678')
        ->and($lead->source)->toBe(LeadSource::QuickForm)
        ->and($lead->service_id)->toBe($this->service->id)
        ->and($lead->area_id)->toBe($this->area->id)
        ->and($lead->hasConsent())->toBeTrue();
});

it('labels a contact-page submission as such', function (): void {
    post('/leads', validPost(['subject' => 'other', 'message' => 'رسالة تجريبية طويلة.', 'form' => 'contact']));

    expect(Lead::query()->latest('id')->firstOrFail()->source)->toBe(LeadSource::Contact);
});

it('refuses a submission with no consent', function (): void {
    post('/leads', validPost(['consent' => null]))->assertSessionHasErrors('consent');

    // Nothing in the pipeline may ring somebody who did not agree to be rung.
    expect(Lead::query()->count())->toBe(0);
});

it('refuses a bad phone and keeps what was typed', function (): void {
    post('/leads', validPost(['phone' => '0221234567']))
        ->assertSessionHasErrors('phone')
        ->assertSessionHasInput('name', 'سيد التجريبي');

    expect(Lead::query()->count())->toBe(0);
});

it('refuses an email that is missing its ending', function (): void {
    post('/leads', validPost(['email' => 'mona@gmail']))->assertSessionHasErrors('email');
    post('/leads', validPost(['email' => 'mona@gmail.com']))->assertSessionHasNoErrors();
});

it('refuses a service or area it does not offer', function (): void {
    post('/leads', validPost(['service' => 'nonexistent-service']))->assertSessionHasErrors('service');
    post('/leads', validPost(['area' => 'atlantis']))->assertSessionHasErrors('area');

    expect(Lead::query()->count())->toBe(0);
});

it('drops a submission that filled the honeypot', function (): void {
    post('/leads', validPost([StoreLeadRequest::HONEYPOT => 'http://spam.example']))
        ->assertSessionHasErrors(StoreLeadRequest::HONEYPOT);

    // A person never sees that field, so anything in it came from a bot.
    expect(Lead::query()->count())->toBe(0);
});

it('throttles repeated submissions from one address', function (): void {
    foreach (range(1, 6) as $i) {
        post('/leads', validPost(['phone' => '0101234567'.$i]))->assertRedirect();
    }

    // A quote form is the one endpoint worth hammering; six a minute is far
    // above anything a person filling a form by hand needs.
    post('/leads', validPost(['phone' => '01099990000']))->assertStatus(429);

    expect(Lead::query()->count())->toBe(6);
});

it('submits without JavaScript, because the SEO rules require it', function (): void {
    // A plain POST with a CSRF token and nothing else: no wire:, no fetch.
    $page = get('/')->assertOk()->content();

    expect($page)->toContain('method="post"');

    post('/leads', validPost())->assertRedirect();
    expect(Lead::query()->count())->toBe(1);
});

it('keeps the campaign that brought the visitor, not the form it was posted from', function (): void {
    // Land on an article from an ad...
    get('/blog?utm_source=google&utm_medium=cpc&utm_campaign=winter&gclid=XYZ789')->assertOk();

    // ...then submit later from somewhere internal.
    post('/leads', validPost());

    $lead = Lead::query()->latest('id')->firstOrFail();

    // The POST carries no query string at all, so without the parked visit
    // this lead would look like it came from nowhere.
    expect($lead->utm_source)->toBe('google')
        ->and($lead->utm_medium)->toBe('cpc')
        ->and($lead->utm_campaign)->toBe('winter')
        ->and($lead->gclid)->toBe('XYZ789')
        ->and($lead->first_touch_source)->toBe('google')
        // Last non-direct: nothing new touched them, so Google still holds it.
        ->and($lead->last_touch_source)->toBe('google');
});

it('records the page the visitor landed on, never the endpoint the form posted to', function (): void {
    get('/blog/'.'?utm_source=facebook')->assertOk();

    post('/leads', validPost());

    $lead = Lead::query()->latest('id')->firstOrFail();

    // `/leads` as a landing page would be worse than recording nothing.
    expect($lead->landing_url)->toContain('/blog')
        ->and($lead->landing_url)->not->toContain('/leads');
});

it('parks the first touch once and leaves it alone', function (): void {
    get('/?utm_source=google')->assertOk();
    get('/services?utm_source=facebook')->assertOk();

    post('/leads', validPost());

    $lead = Lead::query()->latest('id')->firstOrFail();

    // The first touch is the thing that cannot be recovered later; the last
    // one is read fresh each time.
    expect($lead->first_touch_source)->toBe('google')
        ->and($lead->last_touch_source)->toBe('facebook');
});

it('does not treat our own pages as a referring source', function (): void {
    get('/')->assertOk();

    post('/leads', validPost());

    $lead = Lead::query()->latest('id')->firstOrFail();

    expect($lead->first_touch_source)->toBeNull()
        ->and($lead->last_touch_source)->toBeNull();
});

it('offers the WhatsApp fallback in error copy only once a number exists', function (): void {
    $page = get('/')->assertOk()->content();

    // The board's error copy calls for a WhatsApp fallback. With no number
    // configured, a link to nowhere is worse than no link — the same rule the
    // sticky contact bar follows.
    expect($page)->not->toContain('wa.me');

    expect(app(LeadAttribution::class))->toBeInstanceOf(LeadAttribution::class);
});
