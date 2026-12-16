<?php

declare(strict_types=1);

use Finishing\Core\Support\Icons;

it('holds every icon the boards draw, with path data', function (): void {
    $icons = Icons::all();

    expect($icons)->not->toBeEmpty();

    foreach ($icons as $name => $path) {
        expect($name)->toMatch('/^[a-zA-Z]+$/')
            ->and(trim($path))->not->toBe('');
    }
});

it('marks only the icons that point somewhere as directional', function (): void {
    foreach (Icons::DIRECTIONAL as $name) {
        expect(Icons::path($name))->not->toBeNull()
            ->and(Icons::isDirectional($name))->toBeTrue();
    }

    // A clock or a phone must never mirror: the glyph would just be wrong.
    expect(Icons::isDirectional('clock'))->toBeFalse()
        ->and(Icons::isDirectional('phone'))->toBeFalse()
        ->and(Icons::isDirectional('chevD'))->toBeFalse();
});

it('returns null for a name it does not hold', function (): void {
    expect(Icons::path('definitely-not-an-icon'))->toBeNull();
});
