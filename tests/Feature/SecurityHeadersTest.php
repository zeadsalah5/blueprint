<?php

declare(strict_types=1);

use Finishing\Analytics\Settings\AnalyticsSettings;
use Finishing\Seo\Models\NotFoundHit;
use Illuminate\Support\Facades\Artisan;

use function Pest\Laravel\get;

it('sends the protective headers on every page, including a missing one', function (string $path): void {
    $response = get($path);

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy');

    expect((string) $response->headers->get('Content-Security-Policy'))
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->not->toContain("script-src 'self' 'unsafe-inline'");
})->with(['/', '/en', '/quote', '/no-such-page', '/admin/login']);

it('gives every inline script the nonce of its own request', function (): void {
    $settings = app(AnalyticsSettings::class);
    $settings->gtm_container_id = 'GTM-TEST123';
    $settings->save();

    $response = get('/quote')->assertOk();
    $policy = (string) $response->headers->get('Content-Security-Policy');
    preg_match("/'nonce-([^']+)'/", $policy, $match);
    $nonce = $match[1] ?? '';

    expect($nonce)->not->toBe('')->and($policy)->toContain('https://www.googletagmanager.com');

    // JSON-LD is data and never runs, so it needs none.
    preg_match_all('/<script(?![^>]*application\/ld\+json)([^>]*)>/', $response->content(), $scripts);
    expect($scripts[1])->not->toBeEmpty();

    foreach ($scripts[1] as $attributes) {
        expect($attributes)->toContain('nonce="'.$nonce.'"');
    }

    expect((string) get('/quote')->headers->get('Content-Security-Policy'))->not->toContain($nonce);
});

it('does not trust google while nothing is measured', function (): void {
    expect((string) get('/')->headers->get('Content-Security-Policy'))->not->toContain('google');
});

it('forgets dead links nobody asks for any more', function (): void {
    NotFoundHit::query()->create(['path' => '/old', 'hits' => 9, 'last_hit_at' => now()->subDays(91)]);
    NotFoundHit::query()->create(['path' => '/recent', 'hits' => 1, 'last_hit_at' => now()->subDays(3)]);

    Artisan::call('seo:prune-not-found');

    expect(NotFoundHit::query()->pluck('path')->all())->toBe(['/recent']);
});
