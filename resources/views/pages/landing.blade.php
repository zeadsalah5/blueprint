{{--
    One service × area page, from docs/design/pages-desktop-ar/ServiceArea.html.

    The page is split deliberately: what is local to this area is written for
    it and appears first — the intro, the fact box, the local step, the local
    FAQs — and what belongs to the service is borrowed from the service page.
    That division is the whole argument for the page existing. Without the
    local half it is a duplicate; without the borrowed half it is a stub.

    The documented-projects band is absent: `projects_showcase` arrives in
    phase 05. It is also the reason no page here can be published yet — the
    gate requires at least one local project.
--}}
<x-layouts.public :seo="$seo" active="services">

    <section class="wrap" style="padding-block: 28px 64px">
        <x-ui.breadcrumb :items="$crumbs" />

        <div class="row row-wrap" style="gap: 8px; margin-top: 32px">
            <a href="{{ lroute('services.show', $landing->service->slug) }}" class="badge-loc badge-service">
                <x-ui.icon name="layers" size="sm" />{{ $service->name }}
            </a>
            <span class="t-muted" aria-hidden="true">+</span>
            <a href="{{ lroute('areas.show', $landing->area->slug) }}" class="badge-loc badge-area">
                <x-ui.icon name="pin" size="sm" />{{ $areaName }}
            </a>
        </div>

        <div class="sa-hero">
            <div class="sa-txt">
                <h1 class="t-h1">{{ __('landing.title', ['service' => $service->name, 'area' => $areaName]) }}</h1>

                @if ($intro !== [])
                    <p class="t-lead">{{ $intro[0] }}</p>
                @endif

                @if ($facts !== [])
                    <ul class="col" style="gap: 10px">
                        @foreach (array_slice($facts, 0, 3) as $fact)
                            <li class="row t-small" style="gap: 10px; font-weight: 600">
                                <span style="color: var(--color-brand)">
                                    <x-ui.icon :name="$fact->icon ?? 'check'" size="sm" />
                                </span>{{ $fact->title }}
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="row row-wrap m-col" style="gap: 12px">
                    <a href="#quote" class="btn btn-primary" data-event="cta_quote">
                        {{ __('ctaQuote') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                    <x-site.contact-buttons variant="quiet" />
                </div>
            </div>

            <div class="sa-media">
                <x-ui.figure
                    :variant="$page->service->placeholder"
                    :image="$page->service->image"
                    :ratio="1.1"
                    :eager="true"
                    style="border-radius: var(--radius-2xl)"
                />

                <div class="sa-plate">
                    <span class="t-caption t-bold" style="color: var(--color-on-dark-clay)">
                        <x-ui.icon name="pin" size="sm" />
                    </span>
                    <b style="font-size: 22px; line-height: 1.2">{{ $areaName }}</b>
                    <span class="t-caption" style="color: var(--color-on-dark-muted)">{{ $service->name }}</span>
                </div>
            </div>
        </div>
    </section>

    @if ($intro !== [])
        <section class="sec-m bg-white">
            <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
                <div style="grid-column: span 7; display: flex; flex-direction: column; gap: 18px">
                    <x-ui.section-heading
                        :eyebrow="__('landing.localE', ['service' => $service->name])"
                        :title="__('landing.localT', ['area' => $areaName])"
                    />

                    @foreach ($intro as $paragraph)
                        <p class="t-body" style="font-size: 17px; color: var(--color-stone-800)">{{ $paragraph }}</p>
                    @endforeach
                </div>

                @if ($facts !== [])
                    <aside class="fact-box" style="grid-column: 9 / span 4">
                        <h2 class="t-h4">{{ __('landing.boxT', ['area' => $areaName]) }}</h2>
                        <dl>
                            @foreach ($facts as $fact)
                                <div>
                                    <dt class="t-caption t-bold">{{ $fact->title }}</dt>
                                    @if ($fact->text)<dd>{{ $fact->text }}</dd>@endif
                                </div>
                            @endforeach
                        </dl>
                    </aside>
                @endif
            </div>
        </section>
    @endif

    @if ($page->features !== [])
        <section class="sec-m">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('landing.scopeE')"
                        :title="__('landing.scopeT', ['service' => $service->name])"
                        :text="__('landing.scopeD', ['area' => $areaName])"
                    />
                    <a class="lnk" href="{{ lroute('services.show', $landing->service->slug) }}">
                        {{ __('landing.scopeAll') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                </div>

                <ol class="g g3" style="gap: 12px">
                    @foreach ($page->features as $feature)
                        <li class="scope-line">
                            <span class="t-caption t-bold clay-text" style="min-width: 22px">
                                {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <b class="t-small">{{ $feature->title }}</b>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($steps !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('landing.stepsE')"
                        :title="__('landing.stepsT')"
                        :text="__('landing.stepsD', ['area' => $areaName])"
                    />
                </div>

                <ol class="proc" style="--steps: {{ count($steps) }}">
                    @foreach ($steps as $step)
                        @php($isLocal = (bool) ($landing->steps[$loop->index]['is_local'] ?? false))
                        <li class="proc-i">
                            <span @class(['proc-n', 'is-local' => $isLocal])>{{ $step->label() }}</span>
                            <div>
                                <h3 class="t-h4" style="font-size: 17px">{{ $step->title }}</h3>
                                @if ($step->text)
                                    <p class="t-small t-muted" style="margin-top: 4px">{{ $step->text }}</p>
                                @endif
                                @if ($isLocal)
                                    <span class="tag tag-clay" style="margin-top: 8px">
                                        <x-ui.icon name="pin" size="sm" />{{ __('landing.localStep') }}
                                    </span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($page->levels !== [])
        <section class="sec-m">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.lvE')"
                        :title="__('landing.levelsT')"
                        :text="__('landing.levelsD')"
                    />
                </div>

                <div class="g g4 lv-strip" style="gap: 0">
                    @foreach ($page->levels as $level)
                        <a href="#quote" class="lvc" data-event="cta_quote">
                            <span class="row" style="gap: 4px" aria-hidden="true">
                                @for ($bar = 1; $bar <= 4; $bar++)
                                    <span @class(['lv-bar', 'is-filled' => $bar <= $level->rank])></span>
                                @endfor
                            </span>
                            <h3 class="t-h4">{{ $level->name }}</h3>
                            @if ($level->summary)
                                <p class="t-small t-muted" style="flex: 1">{{ $level->summary }}</p>
                            @endif
                            <span class="lnk" style="font-size: 14px; align-self: flex-start">
                                {{ __('home.lvlCta') }} <x-ui.icon name="arrowR" size="sm" />
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($page->related !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('landing.relatedE', ['area' => $areaName])"
                        :title="__('landing.relatedT', ['area' => $areaName])"
                    />
                </div>

                <div class="g g3" style="gap: 12px">
                    @foreach ($page->related as $related)
                        <a href="{{ lroute('services.show', $related->slug) }}" class="locr">
                            <span class="row" style="gap: 12px">
                                <span class="chipi chipi-sm"><x-ui.icon :name="$related->icon ?? 'layers'" /></span>
                                <b>{{ $related->name }}</b>
                            </span>
                            <x-ui.icon name="chevR" size="sm" />
                        </a>
                    @endforeach
                </div>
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

    @if ($nearby !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('landing.nearbyE')"
                        :title="__('landing.nearbyT', ['service' => $service->name])"
                    />
                </div>

                <div class="g g4" style="gap: 12px">
                    @foreach ($nearby as $neighbour)
                        <a href="{{ $neighbour['url'] }}" class="locc">
                            <x-ui.figure
                                class="ph-flat"
                                :variant="'v'.(crc32($neighbour['slug']) % 9 + 1)"
                                :ratio="2.2"
                                :label="false"
                            />
                            <div class="lb">
                                <div>
                                    <b style="display: block">{{ $neighbour['name'] }}</b>
                                    <span class="t-caption" style="font-weight: 600; color: {{ $neighbour['published'] ? 'var(--color-success)' : 'var(--color-text-muted)' }}">
                                        {{ $neighbour['published'] ? __('landing.nearbyHasPage') : __('landing.nearbyAreaPage') }}
                                    </span>
                                </div>
                                <x-ui.icon name="chevR" size="sm" />
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($projects !== [])
        <section class="sec-m bg-white" id="projects">
            <div class="wrap">
                <div class="between" style="margin-bottom: 40px">
                    <x-ui.section-heading
                        :eyebrow="__('home.projEyebrow')"
                        :title="__('home.projTitle')"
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

    <section class="sec-m bg-sand" id="quote">
        <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
            <div style="grid-column: span 5; display: flex; flex-direction: column; gap: 18px">
                <span class="eyebrow">{{ __('ctaQuote') }}</span>
                <h2 class="t-h2">{{ __('landing.quoteT', ['service' => $service->name, 'area' => $areaName]) }}</h2>

                <div class="row row-wrap" style="gap: 8px">
                    <span class="tag tag-green">{{ $service->name }}</span>
                    <span class="tag tag-clay">{{ $areaName }}</span>
                    <span class="t-caption t-muted">{{ __('landing.prefilled') }}</span>
                </div>

                <p class="t-lead">{{ __('qfText') }}</p>
                <x-site.contact-buttons variant="quiet" />
            </div>

            <div class="card" style="grid-column: 7 / span 6; padding: 36px">
                <x-lead.form :columns="2" />
            </div>
        </div>
    </section>
</x-layouts.public>
