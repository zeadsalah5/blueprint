<?php

declare(strict_types=1);

use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Rules\EgyptianMobile;
use Finishing\Crm\Support\ThankYouLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

// ---- the phone rule -------------------------------------------------------

it('accepts an Egyptian mobile in the shapes people actually type', function (string $typed): void {
    $result = Validator::make(['phone' => $typed], ['phone' => [new EgyptianMobile]]);

    expect($result->passes())->toBeTrue("rejected {$typed}");
})->with([
    '01012345678',
    '01112345678',
    '01212345678',
    '01512345678',
    '+201012345678',
    '00201012345678',
    '010 1234 5678',
    '010-1234-5678',
    '٠١٠١٢٣٤٥٦٧٨',
]);

it('rejects a number that is not an Egyptian mobile', function (string $typed): void {
    $result = Validator::make(['phone' => $typed], ['phone' => [new EgyptianMobile]]);

    expect($result->passes())->toBeFalse("accepted {$typed}");
})->with([
    '0221234567',     // a Cairo landline
    '01312345678',    // 013 is not a network
    '0101234567',     // one digit short
    '010123456789',   // one too many
    'not a number',
]);

it('leaves an empty phone to `required`, not to the format rule', function (): void {
    // Laravel skips a non-implicit rule for an empty value, which is the
    // right division: this rule says what a number must look like, and
    // whether one had to be given at all is the form's decision. Asserting
    // otherwise here would hide a missing `required` on a real form.
    expect(Validator::make(['phone' => ''], ['phone' => [new EgyptianMobile]])->passes())->toBeTrue();

    expect(Validator::make(['phone' => ''], ['phone' => ['required', new EgyptianMobile]])->passes())->toBeFalse();
});

it('normalises every accepted shape to the one stored form', function (): void {
    foreach (['+201012345678', '00201012345678', '010 1234 5678', '٠١٠١٢٣٤٥٦٧٨'] as $typed) {
        expect(EgyptianMobile::normalise($typed))->toBe('01012345678');
    }
});

it('leaves an unreadable number to the validator rather than throwing', function (): void {
    // A normaliser that threw would make the error message its caller's job.
    expect(EgyptianMobile::normalise('not a number'))->toBe('');
});

// ---- attribution ----------------------------------------------------------

it('reads the campaign from the query string', function (): void {
    $request = Request::create('/services?utm_source=google&utm_medium=cpc&utm_campaign=finishing&gclid=abc123');
    $request->setLaravelSession(app('session.store'));

    $attribution = LeadAttribution::fromRequest($request);

    expect($attribution->utmSource)->toBe('google')
        ->and($attribution->utmMedium)->toBe('cpc')
        ->and($attribution->utmCampaign)->toBe('finishing')
        ->and($attribution->gclid)->toBe('abc123')
        ->and($attribution->lastTouchSource)->toBe('google');
});

it('falls back to the referring host when there are no UTM parameters', function (): void {
    $request = Request::create('/blog', 'GET', server: ['HTTP_REFERER' => 'https://www.bing.com/search?q=x']);
    $request->setLaravelSession(app('session.store'));

    expect(LeadAttribution::fromRequest($request)->lastTouchSource)->toBe('bing.com');
});

it('does not call our own pages a source', function (): void {
    config(['app.url' => 'https://example.test']);

    $request = Request::create('https://example.test/blog', 'GET', server: [
        'HTTP_REFERER' => 'https://example.test/services',
    ]);
    $request->setLaravelSession(app('session.store'));

    // An internal link did not win the visitor; whatever brought them to the
    // first page did.
    expect(LeadAttribution::fromRequest($request)->lastTouchSource)->toBeNull();
});

it('keeps the first touch from the session while the last touch moves', function (): void {
    $session = app('session.store');
    $session->put(LeadAttribution::SESSION_KEY, [
        'source' => 'google',
        'landing_url' => 'https://example.test/blog/cost',
        'referrer' => 'https://www.google.com/',
    ]);

    $request = Request::create('/quote?utm_source=facebook');
    $request->setLaravelSession($session);

    $attribution = LeadAttribution::fromRequest($request);

    // The article that earned the trust and the ad that got the click are
    // different channels, and both get credit.
    expect($attribution->firstTouchSource)->toBe('google')
        ->and($attribution->lastTouchSource)->toBe('facebook')
        ->and($attribution->landingUrl)->toBe('https://example.test/blog/cost');
});

it('puts the attribution on the lead when one is submitted', function (): void {
    $request = Request::create('/quote?utm_source=google&utm_medium=cpc');
    $request->setLaravelSession(app('session.store'));

    $lead = Lead::factory()->create(
        LeadAttribution::fromRequest($request)->toColumns()
    );

    expect($lead->refresh()->utm_source)->toBe('google')
        ->and($lead->utm_medium)->toBe('cpc')
        ->and($lead->locale)->toBe('ar');
});

// ---- the thank-you page ---------------------------------------------------

it('serves the thank-you page through a signed link and shows the reference', function (): void {
    $lead = Lead::factory()->create(['reference' => 'L-26-00042']);

    $page = get(ThankYouLink::for($lead))->assertOk()->content();

    expect($page)
        ->toContain('L-26-00042')
        // A thank-you page is one of the noindex cases the SEO rules name.
        ->toContain('robots" content="noindex');
});

it('refuses an unsigned or tampered thank-you link', function (): void {
    $lead = Lead::factory()->create();

    // Guessing the URL must not work: it would otherwise let anyone walk the
    // pipeline by changing a parameter.
    get('/thank-you?lead='.$lead->ulid)->assertForbidden();

    $tampered = ThankYouLink::for($lead).'&lead=tampered';
    get($tampered)->assertForbidden();
});

it('404s a signed link whose lead has since been deleted', function (): void {
    $lead = Lead::factory()->create();
    $link = ThankYouLink::for($lead);

    $lead->forceDelete();

    // A signature outlives the row it names.
    get($link)->assertNotFound();
});

it('serves the thank-you page in both locales', function (): void {
    $lead = Lead::factory()->create(['reference' => 'L-26-00007']);

    expect(get(ThankYouLink::forLocale($lead, 'ar'))->assertOk()->content())
        ->toContain('L-26-00007');

    expect(get(ThankYouLink::forLocale($lead, 'en'))->assertOk()->content())
        ->toContain('L-26-00007');
});

it('does not fire generate_lead for a lead staff typed in', function (): void {
    // Only a visitor's own submission is a conversion; a phone call the
    // office logged is not, and counting it would inflate the funnel.
    expect(LeadSource::Manual->isSelfService())->toBeFalse()
        ->and(LeadSource::Phone->isSelfService())->toBeFalse()
        ->and(LeadSource::Quote->isSelfService())->toBeTrue()
        ->and(LeadSource::Contact->isSelfService())->toBeTrue();
});
