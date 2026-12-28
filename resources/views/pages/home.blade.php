{{--
    The homepage.

    Section order, spacing and copy follow docs/design/pages-desktop-ar/Home.html.
    All twelve sections are here from phase 05, but the two that show real
    work — the projects band and the testimonials — still render nothing
    until there is something real in them. That is the "empty optional
    sections are not rendered" rule and the brand rule at once: a heading
    over three placeholder cards would be exactly the invented proof
    CLAUDE.md forbids.
--}}
<x-layouts.public :seo="$seo" active="home">

    @if ($heroTitle)
        <x-home.hero
            :eyebrow="$heroEyebrow"
            :title="$heroTitle"
            :text="$heroText"
            :caption="$heroCaption"
            :images="$images"
            :explore="$line('heroExplore')"
            :visit="$line('heroVisit')"
        >
            <x-home.scope-strip :items="$scopeItems" />
        </x-home.hero>
    @endif

    <x-home.stats :stats="$stats" />

    @if ($catalog->services !== [])
        <section class="sec" id="services">
            <div class="wrap">
                <div class="between" style="margin-bottom: 48px">
                    <x-ui.section-heading
                        :eyebrow="$line('svcEyebrow')"
                        :title="$line('svcTitle')"
                        :text="$line('svcText')"
                        style="max-width: 680px"
                    />
                    <a href="{{ lroute('services.index') }}" class="lnk">
                        {{ __('allServices') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                </div>

                <x-home.service-grid :services="$catalog->services" />
            </div>
        </section>
    @endif

    <x-home.about
        :title="$aboutTitle"
        :text="$aboutText"
        :quote="$aboutQuote"
        :steps="$aboutSteps"
        :eyebrow="$line('whoEyebrow')"
        :images="$images"
    />

    @if ($projects !== [])
        <section class="sec" id="projects">
            <div class="wrap">
                <div class="between" style="margin-bottom: 48px">
                    <x-ui.section-heading
                        :eyebrow="$line('projEyebrow')"
                        :title="$line('projTitle')"
                    />
                    <a class="btn btn-secondary" href="{{ lroute('projects.index') }}">
                        {{ __('viewAll') }} <x-ui.icon name="arrowL" size="sm" class="ic-flip" />
                    </a>
                </div>

                <div class="pg-grid">
                    @foreach ($projects as $project)
                        <x-project.card :project="$project" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($strengths !== [])
        <section class="sec bg-dark" id="why">
            <div class="wrap g g12 t-stack" style="gap: 48px">
                <div style="grid-column: span 4; display: flex; flex-direction: column; gap: 20px">
                    <x-ui.section-heading
                        :eyebrow="$line('whyEyebrow')"
                        :title="$line('whyTitle')"
                    >
                        @if ($line('whyText'))<p class="t-body">{{ $line('whyText') }}</p>@endif
                    </x-ui.section-heading>

                    <div class="hide-t" style="margin-top: 32px; opacity: .5" aria-hidden="true">
                        <x-site.monogram :size="140" stroke="1.1" />
                    </div>
                </div>

                <ol class="why" style="grid-column: 6 / span 7">
                    @foreach ($strengths as $strength)
                        <x-home.why-item :item="$strength" :number="$loop->iteration" />
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($catalog->levels !== [])
        <section class="sec" id="levels">
            <div class="wrap">
                <div class="between" style="margin-bottom: 48px">
                    <x-ui.section-heading
                        :eyebrow="$line('lvlEyebrow')"
                        :title="$line('lvlTitle')"
                        :text="$line('lvlText')"
                        style="max-width: 680px"
                    />
                </div>

                <div class="g g4 m-scroll lv-grid">
                    @foreach ($catalog->levels as $level)
                        <x-level.card :level="$level" />
                    @endforeach
                </div>

                @if ($line('lvlHelp'))
                    <p class="row t-small t-muted" style="gap: 10px; margin-top: 28px; justify-content: center">
                        <x-ui.icon name="info" size="sm" />{{ $line('lvlHelp') }}
                    </p>
                @endif
            </div>
        </section>
    @endif

    @if ($processSteps !== [])
        <section class="sec-m bg-white" id="process">
            <div class="wrap">
                <x-ui.section-heading
                    :eyebrow="$line('procEyebrow')"
                    :title="$line('procTitle')"
                    style="max-width: 680px; margin-bottom: 64px"
                />

                <x-process.timeline :steps="$processSteps" />

                <div class="row m-col" style="gap: 12px; margin-top: 56px; justify-content: center">
                    <a href="#cta" class="btn btn-primary" data-event="cta_quote">
                        {{ __('ctaVisit') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                    <x-site.contact-buttons variant="quiet" />
                </div>
            </div>
        </section>
    @endif

    @if ($catalog->regions !== [])
        <section class="sec" id="areas">
            <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
                <div style="grid-column: span 5; display: flex; flex-direction: column; gap: 20px">
                    <x-ui.section-heading
                        :eyebrow="$line('areaEyebrow')"
                        :title="$line('areaTitle')"
                        :text="$line('areaText')"
                    />

                    <div class="map hide-m" aria-hidden="true">
                        <x-site.coverage-sketch />
                        <span class="ph-tag"><x-ui.icon name="map" size="sm" />{{ __('nAreas') }}</span>
                    </div>
                </div>

                <div style="grid-column: 7 / span 6; display: flex; flex-direction: column; gap: 16px">
                    @foreach ($catalog->regions as $region)
                        <x-area.group-card :region="$region" />
                    @endforeach

                    <div class="area-ask row m-col">
                        @if ($line('areaAsk'))<span class="t-bold">{{ $line('areaAsk') }}</span>@endif
                        <x-site.contact-buttons variant="quiet" size="sm" />
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($testimonials !== [])
        <section class="sec bg-white" id="testimonials">
            <div class="wrap">
                <x-ui.section-heading
                    :eyebrow="$line('testEyebrow')"
                    :title="$line('testTitle')"
                />

                <div class="g g3" style="gap: 24px; margin-top: 48px">
                    @foreach ($testimonials as $quote)
                        <x-testimonial.card :quote="$quote" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($faqs !== [])
        <section class="sec" id="faq">
            <div class="wrap g g12 t-stack" style="gap: 48px">
                <div style="grid-column: span 4; display: flex; flex-direction: column; gap: 20px">
                    <x-ui.section-heading
                        :eyebrow="$line('faqEyebrow')"
                        :title="$line('faqTitle')"
                    >
                        @if ($faqText)
                            <p class="t-body">{{ $faqText }}</p>
                            <x-site.contact-buttons variant="quiet" size="sm" />
                        @endif
                    </x-ui.section-heading>
                </div>

                <x-ui.faq :items="$faqs" style="grid-column: 6 / span 7" />
            </div>
        </section>
    @endif

    <x-ui.cta-banner
        :eyebrow="$line('ctaEyebrow')"
        :title="$line('ctaTitle')"
        :text="$line('ctaText')"
    />
</x-layouts.public>
