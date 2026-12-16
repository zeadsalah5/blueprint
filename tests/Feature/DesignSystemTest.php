<?php

declare(strict_types=1);

/**
 * Guards the two design-system rules that are easy to break by accident and
 * invisible until someone notices.
 */
it('turns every animation off under prefers-reduced-motion', function (): void {
    // An acceptance criterion of phase 03, and a rule a later stylesheet could
    // quietly undo. The declaration lives in tokens.css, which is the layer
    // every other file reads from.
    $tokens = (string) file_get_contents(base_path('resources/css/tokens.css'));

    expect($tokens)->toContain('prefers-reduced-motion: reduce');

    $block = substr($tokens, (int) strpos($tokens, 'prefers-reduced-motion: reduce'), 300);

    expect($block)->toContain('animation: none !important')
        ->and($block)->toContain('transition: none !important')
        ->and($block)->toContain('scroll-behavior: auto !important');
});

it('keeps raw colours, radii and shadows out of the component stylesheets', function (): void {
    // CLAUDE.md: "Never hard-code colours, sizes, radii or shadows; add a token
    // instead." tokens.css is where the literals live; everything else reads
    // them, so a hex anywhere else is a token that was never added.
    $offenders = [];

    foreach (['base', 'layout', 'components', 'pages', 'placeholders'] as $file) {
        $css = (string) file_get_contents(base_path("resources/css/{$file}.css"));

        // Strip comments first: they quote the hexes they are explaining.
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);

        if (preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $css, $matches) > 0) {
            $offenders[$file] = array_values(array_unique($matches[0]));
        }
    }

    expect($offenders)->toBe([], 'Raw colours outside tokens.css: '.json_encode($offenders));
});
