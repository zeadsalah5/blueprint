{{--
    The brand monogram the boards draw: an outlined mark built from the logo
    grid. Decorative everywhere it appears, so always aria-hidden.
--}}
@props([
    'size' => 40,
    'stroke' => '2.6',
    'filled' => false,
    'color' => null,
])

<svg viewBox="0 0 40 40" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false" style="flex: none">
    @if ($filled)
        <rect width="40" height="40" rx="8" fill="var(--color-brand)"></rect>
    @endif
    <path
        d="M9 9h22v22h-8M17 31H9V9M20 9v12h11"
        fill="none"
        stroke="{{ $color ?? ($filled ? 'var(--color-canvas)' : 'var(--color-on-dark-mark)') }}"
        stroke-width="{{ $stroke }}"
        stroke-linecap="square"
    ></path>
</svg>
