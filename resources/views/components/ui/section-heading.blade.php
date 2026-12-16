{{--
    Eyebrow, heading and lead — the opening of every section.

    `level` is a parameter because a page has exactly one H1 (SEO rule) and
    every section heading below it is an H2; a component that hard-coded one
    would force a template to work around it.
--}}
@props([
    'eyebrow' => null,
    'title' => null,
    'text' => null,
    'level' => 'h2',
    'size' => 't-h2',
    'id' => null,
])

<div {{ $attributes->class('col')->merge(['style' => 'gap: 16px']) }}>
    @if ($eyebrow)
        <span class="eyebrow" @if ($id) id="{{ $id }}" @endif>{{ $eyebrow }}</span>
    @endif

    @if ($title)
        <{{ $level }} class="{{ $size }}">{{ $title }}</{{ $level }}>
    @endif

    @if ($text)
        <p class="t-lead">{{ $text }}</p>
    @endif

    {{ $slot }}
</div>
