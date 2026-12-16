{{--
    One icon from the design's own set.

    The paths are the glyphs the approved boards draw (ADR 34), not a Lucide
    package: the boards already pin the exact 1.75-stroke shapes, and a package
    would be a second source of truth that could quietly swap one.

    A directional icon — an arrow, a chevron — is mirrored under RTL by CSS, so
    a template always names the left-to-right glyph and "forward" follows the
    reading direction on its own. A name the set does not hold renders nothing
    rather than an empty box.
--}}
@props([
    'name',
    'size' => 'md',
])

@php
    use Finishing\Core\Support\Icons;

    $path = Icons::path($name);
    $sizeClass = match ($size) {
        'sm' => ' ic-s',
        'lg' => ' ic-l',
        default => '',
    };
    $flip = Icons::isDirectional($name) ? ' ic-flip' : '';
@endphp

@if ($path !== null)
    <svg {{ $attributes->class('ic'.$sizeClass.$flip) }} viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="{{ $path }}"></path>
    </svg>
@endif
