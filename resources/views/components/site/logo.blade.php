{{--
    The company name and strapline beside the monogram.

    The name comes from CompanySettings and is seeded empty, so until the owner
    fills it in the design's own bracketed placeholder shows — a visible
    unknown rather than an invented brand (brand rule).
--}}
@props([
    'tone' => 'dark',
    'link' => true,
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $locale = app()->getLocale();
    $name = trim((string) ($chrome->company()->name[$locale] ?? '')) ?: __('brand');
    $tagline = trim((string) ($chrome->company()->tagline[$locale] ?? '')) ?: __('tagline');
@endphp

@if ($link)
    <a href="{{ lroute('home') }}" aria-label="{{ $name }}" style="text-decoration: none">
@endif

<span class="logo" @if ($tone === 'light') style="color: var(--color-canvas)" @endif>
    <x-site.monogram :filled="true" />
    <span>
        <b>{{ $name }}</b>
        <small @if ($tone === 'light') style="color: var(--color-on-dark-subtle)" @endif>{{ $tagline }}</small>
    </span>
</span>

@if ($link)
    </a>
@endif
