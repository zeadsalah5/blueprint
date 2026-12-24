{{--
    The navigation drawer below 1180px.

    A real dialog: `aria-modal`, focus moved in on open and back to the button
    on close, Escape closes it, and Tab is trapped inside. It starts `hidden`
    so a visitor with no JavaScript never sees a panel they cannot shut — the
    header's links still work for them.
--}}
@props([
    'services' => [],
    'regions' => [],
    'alternates' => [],
])

<button class="scrim" type="button" aria-label="{{ __('closeMenu') }}" hidden data-drawer-scrim></button>

<div class="drawer" id="site-drawer" role="dialog" aria-modal="true" aria-label="{{ __('mainNav') }}" hidden data-drawer>
    <div class="dr-h">
        <x-site.logo :link="false" />
        <button class="burger" type="button" style="display: inline-flex" aria-label="{{ __('closeMenu') }}" data-drawer-close>
            <x-ui.icon name="x" />
        </button>
    </div>

    <nav class="dr-l" aria-label="{{ __('mainNav') }}">
        <a href="{{ lroute('home') }}">{{ __('nHome') }}</a>

        <a href="{{ lroute('services.index') }}">
            {{ __('nServices') }} <x-ui.icon name="chevR" size="sm" />
        </a>

        @if ($services !== [])
            <div class="dr-sub">
                @foreach ($services as $service)
                    <a href="{{ lroute('services.show', $service->slug) }}">{{ $service->name }}</a>
                @endforeach
            </div>
        @endif

        <a href="{{ lroute('areas.index') }}">
            {{ __('nAreas') }} <x-ui.icon name="chevR" size="sm" />
        </a>

        @if ($regions !== [])
            <div class="dr-sub">
                @foreach ($regions as $region)
                    <a href="{{ lroute('areas.index') }}#region-{{ $region->slug }}">{{ $region->name }}</a>
                @endforeach
            </div>
        @endif

        @if (app(\Finishing\Pricing\Support\PricingVisibility::class)->isPublic())
            <a href="{{ lroute('prices') }}">{{ __('nPrices') }} <x-ui.icon name="chevR" size="sm" /></a>
            <a href="{{ lroute('calculator') }}">{{ __('nCalculator') }} <x-ui.icon name="chevR" size="sm" /></a>
        @endif
        @if (app(\Finishing\Pricing\Support\AuditorVisibility::class)->isPublic())
            <a href="{{ lroute('auditor') }}">{{ __('nAuditor') }} <x-ui.icon name="chevR" size="sm" /></a>
        @endif

        @if (app(\App\Support\SiteChrome::class)->hasProjects())
            <a href="{{ lroute('projects.index') }}">{{ __('nProjects') }} <x-ui.icon name="chevR" size="sm" /></a>
        @endif

        @if (app(\App\Support\SiteChrome::class)->hasPosts())
            <a href="{{ lroute('blog.index') }}">{{ __('nBlog') }} <x-ui.icon name="chevR" size="sm" /></a>
        @endif

        <a href="{{ lroute('contact') }}">{{ __('nContact') }} <x-ui.icon name="chevR" size="sm" /></a>
    </nav>

    <div class="dr-foot">
        <a href="{{ lroute('quote') }}" class="btn btn-primary" data-event="cta_quote" data-drawer-close>{{ __('ctaQuote') }}</a>
        <x-site.contact-buttons variant="quiet" />
        <x-site.language-switch :alternates="$alternates" style="justify-content: center" />
    </div>
</div>
