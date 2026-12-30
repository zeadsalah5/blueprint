{{--
    The public site's one layout.

    Language and direction come from the active locale and nothing else: the
    routes are registered once per locale, so a URL serves exactly one
    language.

    Everything in the <head> that search engines read comes from one `SeoData`
    built by the seo module — title, description, canonical, robots, hreflang
    and JSON-LD. The layout no longer decides any of it.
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
    <x-seo.head :seo="$seo" />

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

    {{-- Last in <head>: it must not delay the stylesheet or the fonts, and
         the dataLayer only has to exist before GTM reads it. --}}
    <x-site.measurement />

    @stack('head')
</head>
<body data-contact-track="{{ route('track.contact', absolute: false) }}" data-token="{{ csrf_token() }}">
    <a class="skip" href="#main">{{ __('skip') }}</a>

    <x-site.header :active="$active ?? null" :alternates="$seo->alternates" />

    <main id="main">
        {{ $slot }}
    </main>

    <x-site.footer :alternates="$seo->alternates" />
    @if ($contactBar ?? true)
        <x-site.contact-bar />
    @endif
</body>
</html>
