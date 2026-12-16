{{--
    The services index.

    Section order follows docs/design/pages-desktop-ar/Services.html: hero,
    "where to start", the sticky group navigation, the featured pair, then one
    band per category in the design's five rotating compositions.
--}}
<x-layouts.public :title="$title" :description="$description" :alternates="$alternates" active="services">

    <section class="wrap" style="padding-block: 32px 64px">
        <x-ui.breadcrumb :items="[['label' => __('services.hE'), 'current' => true]]" />

        <div class="g g12 t-stack" style="gap: 48px; align-items: end; margin-top: 40px">
            <div style="grid-column: span 7; display: flex; flex-direction: column; gap: 22px; padding-bottom: 8px">
                <span class="eyebrow">{{ __('services.hE') }}</span>
                <h1 class="t-h1">{{ __('services.hT') }}</h1>
                <p class="t-lead" style="max-width: 600px">{{ __('services.hD') }}</p>

                <div class="row row-wrap m-col" style="gap: 12px">
                    <a href="#cta" class="btn btn-primary" data-event="cta_quote">
                        {{ __('ctaQuote') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                    <x-site.contact-buttons variant="quiet" />
                </div>
            </div>

            <div style="grid-column: 8 / span 5">
                <x-ui.figure variant="v2" :ratio="1.1" style="height: 460px; border-radius: var(--radius-2xl)" />
            </div>
        </div>
    </section>

    @if ($index->groups !== [])
        <section class="wrap" style="padding-bottom: 72px">
            <div class="g g12 t-stack" style="gap: 40px; align-items: start; padding-top: 40px; border-top: 1px solid var(--color-ink)">
                <div style="grid-column: span 4">
                    <h2 class="t-h3">{{ __('services.introT') }}</h2>
                    <p class="t-body t-small" style="margin-top: 10px">{{ __('services.introD') }}</p>
                </div>

                <div class="g g3" style="grid-column: 5 / span 8; gap: 16px">
                    @foreach (array_slice($index->groups, 0, 3) as $group)
                        <a href="#group-{{ $group->slug }}" class="sct">
                            <span class="chipi"><x-ui.icon :name="$group->icon ?? 'layers'" /></span>
                            <b class="t-h4" style="font-size: 18px">{{ $group->name }}</b>
                            @if ($group->summary)
                                <span class="t-small t-muted" style="flex: 1">{{ $group->summary }}</span>
                            @endif
                            <span class="lnk" style="align-self: flex-start; font-size: 14px">
                                <x-ui.icon name="arrowR" size="sm" />
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <x-ui.sub-nav
            :label="__('services.navL')"
            :items="collect($index->groups)->map(fn ($group) => [
                'id' => 'group-'.$group->slug,
                'label' => $group->name,
                'count' => $group->count(),
            ])->all()"
        />
    @endif

    @if ($index->featured !== [])
        <section class="sec-m">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('services.featE')"
                        :title="__('services.featT')"
                        :text="__('services.featD')"
                    />
                </div>

                <div class="g g12" style="gap: 24px">
                    @php($lead = $index->featured[0])

                    <x-service.plain-card
                        :service="$lead"
                        :ratio="1.1"
                        style="grid-column: span 7"
                    />

                    <div style="grid-column: span 5; display: flex; flex-direction: column; gap: 28px">
                        @foreach (array_slice($index->featured, 1, 2) as $service)
                            <x-service.plain-card :service="$service" :ratio="2" />
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    @foreach ($index->groups as $group)
        <x-service.category-section
            :group="$group"
            :position="$loop->iteration"
            :total="count($index->groups)"
        />
    @endforeach

    @if ($processSteps !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('services.howE')"
                        :title="__('services.howT')"
                        :text="__('services.howD')"
                    />
                </div>

                <x-process.timeline :steps="array_slice($processSteps, 0, 4)" />
            </div>
        </section>
    @endif

    @if ($faqs !== [])
        <section class="sec-m bg-white">
            <div class="wrap g g12 t-stack" style="gap: 48px">
                <div style="grid-column: span 4">
                    <span class="eyebrow">{{ __('home.faqEyebrow') }}</span>
                    <h2 class="t-h2" style="margin-top: 16px">{{ __('faqTitleS') }}</h2>
                </div>
                <x-ui.faq :items="$faqs" style="grid-column: 6 / span 7" />
            </div>
        </section>
    @endif

    <section class="sec-m bg-sand" id="cta">
        <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
            <div style="grid-column: span 5; display: flex; flex-direction: column; gap: 18px">
                <span class="eyebrow">{{ __('ctaQuote') }}</span>
                <h2 class="t-h2">{{ __('qfTitle') }}</h2>
                <p class="t-lead">{{ __('qfText') }}</p>
                <x-site.contact-buttons variant="quiet" />
            </div>

            <div class="card" style="grid-column: 7 / span 6; padding: 36px">
                <x-lead.form :columns="2" />
            </div>
        </div>
    </section>
</x-layouts.public>
