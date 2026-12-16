{{--
    The public site's one layout.

    Language and direction come from the active locale and nothing else: the
    routes are registered once per locale, so a URL serves exactly one
    language. hreflang alternates are passed in by the page and are emitted
    only when the record really exists in both languages.
--}}
@php
    use Finishing\Core\Support\Locales;

    $locale = app()->getLocale();
    $dir = Locales::direction($locale);
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::tag($locale) }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('brand') }}</title>

    @isset($description)
        <meta name="description" content="{{ $description }}">
    @endisset

    @isset($robots)
        <meta name="robots" content="{{ $robots }}">
    @endisset

    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">

    {{-- Only a real pair: a page with no translation publishes no alternate. --}}
    @foreach ($alternates ?? [] as $alternateLocale => $alternateUrl)
        <link rel="alternate" hreflang="{{ Locales::tag($alternateLocale) }}" href="{{ $alternateUrl }}">
    @endforeach
    @if (($alternates ?? []) !== [])
        <link rel="alternate" hreflang="x-default" href="{{ $alternates[Locales::DEFAULT] ?? url()->current() }}">
    @endif

    {{--
        400 and 700 of the locale's primary family, which is everything above
        the fold. Preloading more would compete with the hero image for the
        same connection.
    --}}
    @foreach (($locale === 'ar'
        ? ['ibm-plex-sans-arabic-400-arabic', 'ibm-plex-sans-arabic-700-arabic', 'ibm-plex-sans-arabic-400-latin']
        : ['manrope-var-latin']) as $font)
        <link rel="preload" as="font" type="font/woff2" href="{{ asset("fonts/{$font}.woff2") }}" crossorigin>
    @endforeach

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body>
    <a class="skip" href="#main">{{ __('skip') }}</a>

    <x-site.header :active="$active ?? null" :alternates="$alternates ?? []" />

    <main id="main">
        {{ $slot }}
    </main>

    <x-site.footer :alternates="$alternates ?? []" />
    <x-site.contact-bar />
</body>
</html>
