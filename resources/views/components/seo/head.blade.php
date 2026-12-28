{{--
    Everything the engine decided, rendered once.

    No template assembles a title or picks a robots value any more: they come
    from `BuildSeoData`, so the rules — fall back to the record, never
    advertise half a translation, noindex anything unpublished — hold on every
    page by construction rather than by each page remembering them.

    A tag whose value is null is not rendered. An empty `<meta
    name="description">` is a worse signal than no description at all.
--}}
@props(['seo'])

@php
    use Finishing\Core\Support\Locales;
@endphp

<title>{{ $seo->title }}</title>

@if ($seo->description)
    <meta name="description" content="{{ $seo->description }}">
@endif

<meta name="robots" content="{{ $seo->robots }}">
<link rel="canonical" href="{{ $seo->canonical }}">

{{-- A pair only when both translations are published, never a self-reference. --}}
@foreach ($seo->alternates as $locale => $url)
    <link rel="alternate" hreflang="{{ Locales::tag($locale) }}" href="{{ $url }}">
@endforeach
@if ($seo->alternates !== [])
    <link rel="alternate" hreflang="x-default" href="{{ $seo->alternates[Locales::DEFAULT] ?? $seo->canonical }}">
@endif

<meta property="og:type" content="website">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:url" content="{{ $seo->canonical }}">
<meta property="og:locale" content="{{ str_replace('-', '_', Locales::tag(app()->getLocale())) }}">
@if ($seo->description)
    <meta property="og:description" content="{{ $seo->description }}">
@endif
@if ($seo->image)
    <meta property="og:image" content="{{ $seo->image }}">
    @if ($seo->imageAlt)
        <meta property="og:image:alt" content="{{ $seo->imageAlt }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="twitter:card" content="summary">
@endif

@foreach ($seo->graphs as $graph)
    <script type="application/ld+json">{!! $graph !!}</script>
@endforeach
