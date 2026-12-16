{{--
    The areas index.

    Only areas the company has switched on appear — `is_active` is the single
    gate (ADR 29), because an active area means a public page and a promise to
    show up there.
--}}
<x-layouts.public :title="$title" :description="$description" :alternates="$alternates" active="areas">

    <section class="wrap" style="padding-block: 28px 72px">
        <x-ui.breadcrumb :items="[['label' => __('areas.hE'), 'current' => true]]" />

        <div class="g g12 t-stack" style="gap: 48px; margin-top: 36px; align-items: center">
            <div style="grid-column: span 6; display: flex; flex-direction: column; gap: 22px">
                <span class="eyebrow">{{ __('areas.hE') }}</span>
                <h1 class="t-h1">{{ __('areas.hT') }}</h1>
                <p class="t-lead">{{ __('areas.hD') }}</p>

                @if ($index->index !== [])
                    <x-area.search :index="$index->index" />
                @endif
            </div>

            @if ($index->regions !== [])
                <div style="grid-column: 7 / span 6">
                    <x-site.coverage-map :regions="$index->regions" />
                </div>
            @endif
        </div>

        @if ($scopeItems !== [])
            <ul class="g g3" style="gap: 24px; margin-top: 64px; padding-top: 32px; border-top: 1px solid var(--color-ink)">
                @foreach (array_slice($scopeItems, 0, 3) as $item)
                    <li class="row" style="gap: 16px; align-items: flex-start">
                        <span class="chipi"><x-ui.icon :name="$item->icon ?? 'layers'" /></span>
                        <span>
                            <b style="display: block">{{ $item->title }}</b>
                            @if ($item->text)<span class="t-small t-muted">{{ $item->text }}</span>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <x-area.nav :regions="$index->regions" />

    @foreach ($index->regions as $region)
        <x-area.region
            :region="$region"
            :position="$loop->iteration"
            :tone="$loop->index % 2 === 1 ? 'white' : 'canvas'"
        />
    @endforeach

    @if ($index->matrix !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('areas.mxE')"
                        :title="__('areas.mxT')"
                        :text="__('areas.mxD')"
                    />
                </div>

                <x-area.matrix :regions="$index->regions" :matrix="$index->matrix" />
            </div>
        </section>
    @endif

    @if ($faqs !== [])
        <section class="sec-m">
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
                <h2 class="t-h2">{{ __('areas.qfTitle') }}</h2>
                <p class="t-lead">{{ __('qfText') }}</p>
                <x-site.contact-buttons variant="quiet" />
            </div>

            <div class="card" style="grid-column: 7 / span 6; padding: 36px">
                <x-lead.form :columns="2" />
            </div>
        </div>
    </section>
</x-layouts.public>
