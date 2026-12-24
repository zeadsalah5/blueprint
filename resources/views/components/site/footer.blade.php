{{--
    The footer.

    Every contact row is conditional: a phone, a WhatsApp number, an email, the
    working hours and the address each appear only once the owner has entered
    them. An empty column is dropped rather than printed as a heading over
    nothing, and the address is hidden entirely for a service-area business,
    which is what Google requires.
--}}
@props([
    'alternates' => [],
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $company = $chrome->company();
    $locale = app()->getLocale();
    $services = $chrome->services()->all();
    $regions = $chrome->regions();
    $intro = trim((string) ($company->intro[$locale] ?? '')) ?: __('fDesc');
    $brand = trim((string) ($company->name[$locale] ?? '')) ?: __('brand');
    $hours = $company->openingHours();
@endphp

<footer class="ftr">
    <div class="wrap" style="padding-block: 80px 32px">
        <div class="g g12" style="gap: 40px">
            <div style="grid-column: span 4; display: flex; flex-direction: column; gap: 20px">
                <x-site.logo tone="light" :link="false" />

                <p class="t-small" style="line-height: 1.8; max-width: 340px">{{ $intro }}</p>

                @if ($company->socials !== [])
                    <div class="row" style="gap: 8px">
                        @foreach ($company->socials as $platform => $url)
                            @if (is_string($url) && trim($url) !== '')
                                <a class="soc" href="{{ $url }}" rel="noopener nofollow" target="_blank"
                                   aria-label="{{ ucfirst((string) $platform) }}">
                                    <span aria-hidden="true">{{ strtoupper(substr((string) $platform, 0, 2)) }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($services !== [])
                <div style="grid-column: span 3">
                    <h2 class="ftr-h">{{ __('fServices') }}</h2>
                    <ul>
                        @foreach ($services as $service)
                            <li><a href="{{ lroute('services.show', $service->slug) }}">{{ $service->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div style="grid-column: span 2">
                <h2 class="ftr-h">{{ __('fPages') }}</h2>
                <ul>
                    <li><a href="{{ lroute('services.index') }}">{{ __('nServices') }}</a></li>
                    <li><a href="{{ lroute('areas.index') }}">{{ __('nAreas') }}</a></li>
                    @if ($chrome->hasPage(\Finishing\Content\Enums\PageKey::About))
                        <li><a href="{{ lroute('about') }}">{{ __('nAbout') }}</a></li>
                    @endif
                    @if ($chrome->hasProjects())
                        <li><a href="{{ lroute('projects.index') }}">{{ __('nProjects') }}</a></li>
                    @endif
                    @if ($chrome->hasPosts())
                        <li><a href="{{ lroute('blog.index') }}">{{ __('nBlog') }}</a></li>
                    @endif
                    <li><a href="{{ lroute('contact') }}">{{ __('nContact') }}</a></li>
                    @if (app(\Finishing\Pricing\Support\PricingVisibility::class)->isPublic())
                        <li><a href="{{ lroute('prices') }}">{{ __('nPrices') }}</a></li>
                        <li><a href="{{ lroute('calculator') }}">{{ __('nCalculator') }}</a></li>
                    @endif
                    @if (app(\Finishing\Pricing\Support\AuditorVisibility::class)->isPublic())
                        <li><a href="{{ lroute('auditor') }}">{{ __('nAuditor') }}</a></li>
                    @endif
                </ul>

                @if ($regions !== [])
                    <h2 class="ftr-h" style="margin-top: 28px">{{ __('fAreas') }}</h2>
                    <ul>
                        @foreach ($regions as $region)
                            @foreach (array_slice($region->areas, 0, 3) as $area)
                                <li><a href="{{ lroute('areas.show', $area->slug) }}">{{ $area->name }}</a></li>
                            @endforeach
                        @endforeach
                    </ul>
                @endif
            </div>

            <div style="grid-column: span 3">
                <h2 class="ftr-h">{{ __('fContact') }}</h2>
                <ul>
                    @if ($chrome->phoneHref())
                        <li>
                            <a class="row" style="gap: 10px" href="{{ $chrome->phoneHref() }}" data-event="click_phone">
                                <x-ui.icon name="phone" size="sm" />
                                <span dir="ltr">{{ $company->primaryPhone() }}</span>
                            </a>
                        </li>
                    @endif

                    @if ($chrome->whatsappHref())
                        <li>
                            <a class="row" style="gap: 10px" href="{{ $chrome->whatsappHref() }}" data-event="click_whatsapp" rel="noopener" target="_blank">
                                <x-ui.icon name="msg" size="sm" />
                                <span dir="ltr">{{ $company->whatsapp }}</span>
                            </a>
                        </li>
                    @endif

                    @if ($chrome->emailHref())
                        <li>
                            <a class="row" style="gap: 10px" href="{{ $chrome->emailHref() }}">
                                <x-ui.icon name="mail" size="sm" />
                                <span dir="ltr">{{ $company->emails[0] }}</span>
                            </a>
                        </li>
                    @endif

                    @foreach ($hours as $day => $range)
                        @if ($loop->first)
                            <li class="row" style="gap: 10px">
                                <x-ui.icon name="clock" size="sm" />
                                <span>{{ __("days.{$day}") }} <span dir="ltr">{{ $range['opens'] }}–{{ $range['closes'] }}</span></span>
                            </li>
                        @endif
                    @endforeach

                    @if ($company->showsAddress())
                        <li class="row" style="gap: 10px">
                            <x-ui.icon name="pin" size="sm" />
                            <span>{{ collect([$company->address_line, $company->address_district, $company->address_city])->filter()->implode('، ') }}</span>
                        </li>
                    @endif
                </ul>

                <a href="{{ lroute('quote') }}" class="btn btn-light btn-sm" style="margin-top: 12px" data-event="cta_quote">{{ __('ctaQuote') }}</a>
            </div>
        </div>

        <hr class="rule" style="background: rgb(from var(--color-canvas) r g b / .12); margin: 56px 0 24px">

        <div class="between t-small" style="align-items: center">
            <span>{{ __('copy', ['year' => now()->timezone('Africa/Cairo')->year, 'brand' => $brand]) }}</span>
            <div class="row row-wrap" style="gap: 20px">
                @foreach ([\Finishing\Content\Enums\PageKey::Privacy, \Finishing\Content\Enums\PageKey::Terms] as $legal)
                    @if ($chrome->hasPage($legal))
                        <a href="{{ lroute($legal->value) }}">{{ __($legal->value) }}</a>
                    @endif
                @endforeach
                <x-site.language-switch :alternates="$alternates" tone="light" />
            </div>
        </div>
    </div>
</footer>
