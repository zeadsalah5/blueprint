{{--
    Every error page.

    It asks the database for nothing. The 500 page is shown when something is
    already broken, and an error page that fails too shows the visitor a blank
    screen.
--}}
@props(['code'])
@php
    use Finishing\Core\Support\Locales;

    // The locale middleware has not run for an address that matched no route.
    $locale = request()->is('en', 'en/*') ? 'en' : 'ar';
    app()->setLocale($locale);
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::tag($locale) }}" dir="{{ Locales::direction($locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("error.{$code}.t") }}</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <main class="wrap col" style="min-height: 100vh; justify-content: center; gap: 18px; max-width: 680px; padding-block: 48px">
        <span class="eyebrow">{{ $code }}</span>
        <h1 class="t-h1">{{ __("error.{$code}.t") }}</h1>
        <p class="t-lead">{{ __("error.{$code}.d") }}</p>
        {{-- Written here and not passed in: a slot is rendered before this
             component has set the language. --}}
        @unless ($code === '503')
            <div class="row row-wrap" style="gap: 12px">
                <a class="btn btn-primary" href="{{ lroute('home') }}">{{ __('crumbHome') }}</a>
                @if ($code === '404')
                    <a class="btn btn-secondary" href="{{ lroute('services.index') }}">{{ __('nServices') }}</a>
                    <a class="btn btn-quiet" href="{{ lroute('contact') }}">{{ __('nContact') }}</a>
                @endif
            </div>
        @endunless
    </main>
</body>
</html>
