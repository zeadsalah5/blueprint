{{--
    The hero: the page's single H1, the two primary calls to action, and the
    image grid.

    The main image is the LCP element, so it is the one image on the site
    rendered eagerly with fetchpriority="high". Everything else on every page
    is lazy.

    The whole block renders only when the hero has a title — an unfilled
    homepage shows the rest of the page rather than an empty banner.
--}}
@props([
    'eyebrow' => null,
    'title',
    'text' => null,
    'caption' => null,
    'images' => null,
    'explore' => null,
    'visit' => null,
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $company = $chrome->company();
@endphp

<section class="hero">
    <div class="wrap g g12 t-stack" style="gap: 40px; align-items: center">
        <div class="hero-txt">
            @if ($eyebrow)<span class="eyebrow">{{ $eyebrow }}</span>@endif

            <h1 class="t-display hero-h">{{ $title }}</h1>

            @if ($text)<p class="t-lead" style="max-width: 520px">{{ $text }}</p>@endif

            <div class="row row-wrap m-col" style="gap: 12px">
                <a href="#cta" class="btn btn-primary" data-event="cta_quote">
                    {{ __('ctaQuote') }} <x-ui.icon name="arrowR" size="sm" />
                </a>
                @if ($explore)<a href="{{ lroute('services.index') }}" class="btn btn-secondary">{{ $explore }}</a>@endif
            </div>

            <div class="row row-wrap t-small t-muted" style="gap: 18px">
                @if ($chrome->phoneHref())
                    <a href="{{ $chrome->phoneHref() }}" class="row" data-event="click_phone"
                       style="gap: 8px; text-decoration: none; font-weight: 600; color: var(--color-ink)">
                        <x-ui.icon name="phone" size="sm" />
                        <bdi dir="ltr">{{ $company->primaryPhone() }}</bdi>
                    </a>
                @endif
                @if ($visit)
                    <span class="row" style="gap: 8px">
                        <x-ui.icon name="cal" size="sm" />{{ $visit }}
                    </span>
                @endif
            </div>
        </div>

        <div class="hero-media">
            <div class="hm-frame" aria-hidden="true"></div>

            <x-ui.figure class="hm-main zoom" brand="forest" :image="$images?->main" :ratio="1.1" :eager="true" width="395" />
            <x-ui.figure class="hm-side" brand="sand" :image="$images?->side" :ratio="1.4" width="189" phone="50vw" />
            <x-ui.figure class="hm-side2" brand="clay" :image="$images?->sideTwo" :ratio="1.4" width="189" phone="50vw" />

            @if ($caption)
                <p class="hm-cap t-caption t-muted">{{ $caption }}</p>
            @endif
        </div>
    </div>

    {{ $slot }}
</section>
