{{--
    A page meant for one customer: the logo, a way to call, and the document.

    No menu, no footer and no measurement. The address is a private link, and
    a measurement script would report it.
--}}
@props(['title'])
@php
    use Finishing\Core\Support\Locales;

    $locale = app()->getLocale();
    $chrome = app(\App\Support\SiteChrome::class);
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::tag($locale) }}" dir="{{ Locales::direction($locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="same-origin">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes }}>
    <a class="skip" href="#main">{{ __('skip') }}</a>
    <header class="doc-h">
        <div class="wrap doc-in row">
            <x-site.logo />
            <div class="row" style="gap: 10px">
                @if ($chrome->whatsappHref())
                    <a class="arr" href="{{ $chrome->whatsappHref() }}" aria-label="{{ __('quotation.whatsapp') }}"><x-ui.icon name="msg" size="sm" /></a>
                @endif
                @if ($chrome->phoneHref())
                    <a class="arr" href="{{ $chrome->phoneHref() }}" aria-label="{{ __('quotation.call') }}"><x-ui.icon name="phone" size="sm" /></a>
                @endif
            </div>
        </div>
    </header>
    <main id="main" class="wrap doc">
        {{ $slot }}
    </main>
</body>
</html>
