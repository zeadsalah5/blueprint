{{--
    The sticky header.

    80px tall, compacting to 68 after 24px of scroll (behaviour spec). The full
    navigation shows from 1180px and the drawer takes over below, which is what
    `--breakpoint-nav` is for.

    Every link is a real link and both dropdowns are in the markup: the script
    toggles visibility and manages aria-expanded, and with no script at all the
    header is still a working navigation.
--}}
@props([
    'active' => null,
    'alternates' => [],
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $services = $chrome->services()->all();
    $regions = $chrome->regions();
@endphp

<header class="hdr" data-header>
    <div class="wrap hdr-in">
        <x-site.logo />

        <nav class="nav" aria-label="{{ __('mainNav') }}">
            <a href="{{ lroute('home') }}" @class(['nl', 'is-on' => $active === 'home'])>{{ __('nHome') }}</a>

            @if ($services !== [])
                <div class="dd-w" data-dropdown>
                    <button class="nl" type="button" aria-expanded="false" aria-haspopup="true" data-dropdown-toggle>
                        {{ __('nServices') }} <x-ui.icon name="chevD" size="sm" />
                    </button>
                    <x-site.mega-menu :services="$services" />
                </div>
            @else
                <a href="{{ lroute('services.index') }}" @class(['nl', 'is-on' => $active === 'services'])>{{ __('nServices') }}</a>
            @endif

            @if ($regions !== [])
                <div class="dd-w" data-dropdown>
                    <button class="nl" type="button" aria-expanded="false" aria-haspopup="true" data-dropdown-toggle>
                        {{ __('nAreas') }} <x-ui.icon name="chevD" size="sm" />
                    </button>
                    <x-site.areas-menu :regions="$regions" />
                </div>
            @else
                <a href="{{ lroute('areas.index') }}" @class(['nl', 'is-on' => $active === 'areas'])>{{ __('nAreas') }}</a>
            @endif

            @if (app(\Finishing\Pricing\Support\PricingVisibility::class)->isPublic())
                <a href="{{ lroute('prices') }}" @class(['nl', 'is-on' => $active === 'prices'])>{{ __('nPrices') }}</a>
            @endif

            @if (app(\App\Support\SiteChrome::class)->hasProjects())
                <a href="{{ lroute('projects.index') }}" @class(['nl', 'is-on' => $active === 'projects'])>{{ __('nProjects') }}</a>
            @endif

            @if (app(\App\Support\SiteChrome::class)->hasPosts())
                <a href="{{ lroute('blog.index') }}" @class(['nl', 'is-on' => $active === 'blog'])>{{ __('nBlog') }}</a>
            @endif

            <a href="{{ lroute('contact') }}" @class(['nl', 'is-on' => $active === 'contact'])>{{ __('nContact') }}</a>
        </nav>

        <div class="hdr-act">
            <x-site.language-switch :alternates="$alternates" />

            <a href="{{ lroute('quote') }}" class="btn btn-primary btn-sm hide-m" data-event="cta_quote">{{ __('ctaQuote') }}</a>

            <button
                class="burger"
                type="button"
                aria-label="{{ __('openMenu') }}"
                aria-expanded="false"
                aria-controls="site-drawer"
                data-drawer-open
            >
                <x-ui.icon name="menu" />
            </button>
        </div>
    </div>
</header>

<x-site.mobile-drawer :services="$services" :regions="$regions" :alternates="$alternates" />
