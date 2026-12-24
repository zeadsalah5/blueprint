<?php

declare(strict_types=1);

use Finishing\Seo\Actions\BuildRobotsTxt;
use Finishing\Seo\Support\Robots;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/**
 * The preview deployment went out with a hand-written robots.txt on the
 * server that blocked Googlebot, allowed everyone else, and sat next to pages
 * whose own markup still said "index, follow". Nothing in the repository said
 * any of that, so nothing could catch it. These tests make the deployment's
 * indexability one switch that is read in both places.
 */
it('serves the normal robots.txt when indexing is allowed', function (): void {
    config()->set('seo.block_indexing', false);

    $txt = app(BuildRobotsTxt::class)->handle();

    expect($txt)->toContain('Disallow: /admin')
        ->and($txt)->toContain('Sitemap: ')
        ->and($txt)->not->toContain('Disallow: /'.PHP_EOL);
});

it('disallows every crawler when the deployment is blocked', function (): void {
    config()->set('seo.block_indexing', true);

    $txt = app(BuildRobotsTxt::class)->handle();

    expect($txt)->toContain('User-agent: *')
        ->and($txt)->toContain('Disallow: /')
        // No sitemap and no per-crawler allowances: a blocked deployment must
        // not hand a crawler a list of its own URLs.
        ->and($txt)->not->toContain('Sitemap:')
        ->and($txt)->not->toContain('GPTBot');
});

it('sends noindex and nofollow on every page when blocked', function (): void {
    config()->set('seo.block_indexing', true);

    expect(Robots::for(true))->toBe('noindex, nofollow')
        ->and(Robots::for(false))->toBe('noindex, nofollow');
});

it('leaves page directives alone when indexing is allowed', function (): void {
    config()->set('seo.block_indexing', false);

    expect(Robots::for(true))->toStartWith('index, follow')
        ->and(Robots::for(false))->toBe('noindex, follow');
});

it('serves the blocking file over HTTP, not just from the action', function (): void {
    config()->set('seo.block_indexing', true);

    get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /')
        ->assertDontSee('Sitemap:');
});

it('puts noindex in the rendered head of the home page when blocked', function (): void {
    config()->set('seo.block_indexing', true);

    get('/')
        ->assertOk()
        ->assertSee('noindex, nofollow', escape: false);
});
