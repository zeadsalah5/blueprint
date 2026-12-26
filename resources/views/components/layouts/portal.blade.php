{{-- The client portal. A page about somebody's home: no index, no measurement. --}}
@props(['title'])
@php
    use Finishing\Core\Support\Locales;

    $locale = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::tag($locale) }}" dir="{{ Locales::direction($locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="same-origin">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/css/field.css', 'resources/js/portal.js'])
</head>
<body class="fa">
    <a class="skip" href="#main">{{ __('skip') }}</a>
    <header class="fa-top">
        <a class="fa-brand" href="{{ route('filament.portal.projects') }}"><x-site.monogram :size="30" color="var(--color-canvas)" /><span>{{ __('portal.name') }}</span></a>
        <div class="fa-top-end">
            <livewire:portal-bell />
            <form method="post" action="{{ route('filament.portal.auth.logout') }}">
                @csrf
                <button class="fa-link" type="submit">{{ __('field.signOut') }}</button>
            </form>
        </div>
    </header>
    <main class="fa-main fa-wide" id="main">{{ $slot }}</main>
</body>
</html>
