{{--
    One area page.

    The charcoal hero puts the place name at display size, because that is what
    a visitor searched for. Below it, only what is true here: the services
    switched on, what is particular about the place, and where else the company
    works in the same governorate.
--}}
<x-layouts.public :seo="$seo" active="areas">

    @php($area = $page->area)

    <section class="place-hero">
        <div class="wrap" style="padding-block: 28px 0">
            <div class="crumb-on-dark">
                <x-ui.breadcrumb :items="$crumbs" />
            </div>

            <div class="g g12 t-stack" style="gap: 48px; margin-top: 40px; align-items: end">
                <div style="grid-column: span 7; display: flex; flex-direction: column; gap: 22px; padding-bottom: 64px">
                    @if ($page->regionName)
                        <span class="badge-loc" style="align-self: flex-start">
                            <x-ui.icon name="pin" size="sm" />{{ $page->regionName }}
                        </span>
                    @endif

                    <h1 class="place-name">{{ $area->name }}</h1>

                    @if ($page->introParagraphs !== [])
                        <p class="t-lead" style="color: var(--color-on-dark-muted); max-width: 600px">
                            {{ $page->introParagraphs[0] }}
                        </p>
                    @endif

                    <div class="row row-wrap m-col" style="gap: 12px">
                        <a href="#quote" class="btn btn-light" data-event="cta_quote">
                            {{ __('areaDetail.visit', ['area' => $area->name]) }} <x-ui.icon name="arrowR" size="sm" />
                        </a>
                        <x-site.contact-buttons variant="ghost" />
                    </div>
                </div>

                <div class="hide-m" style="grid-column: 8 / span 5; position: relative; align-self: stretch; min-height: 460px">
                    <x-ui.figure
                        brand="forest"
                        :image="$area->image"
                        :ratio="1.1"
                        :eager="true"
                        style="position: absolute; inset: 0; height: 100%; border-radius: var(--radius-2xl) var(--radius-2xl) 0 0"
                    />
                </div>
            </div>
        </div>
    </section>

    @if ($page->glance !== [])
        <section class="wrap" style="margin-top: -1px">
            <dl class="glance">
                @foreach ($page->glance as $fact)
                    <div>
                        <dt class="t-caption t-bold t-muted">{{ $fact->label }}</dt>
                        <dd>{{ $fact->value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if (count($page->introParagraphs) > 1 || $page->notes !== [])
        <section class="sec-m">
            <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
                @if (count($page->introParagraphs) > 1)
                    <div style="grid-column: span 7; display: flex; flex-direction: column; gap: 20px">
                        @if ($page->introHeading)
                            <x-ui.section-heading :eyebrow="__('areaDetail.inE')" :title="$page->introHeading" />
                        @endif

                        @foreach (array_slice($page->introParagraphs, 1) as $paragraph)
                            <p class="t-body" style="font-size: 17px; color: var(--color-stone-800)">{{ $paragraph }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($page->notes !== [])
                    <aside class="card" style="grid-column: 9 / span 4">
                        <div style="padding: 28px; display: flex; flex-direction: column; gap: 4px">
                            <h2 class="t-h4" style="margin-bottom: 10px">{{ __('areaDetail.notesT') }}</h2>

                            @foreach ($page->notes as $note)
                                <div class="row" style="gap: 14px; align-items: flex-start; padding: 14px 0; border-top: 1px solid var(--color-stone-100)">
                                    <span class="clay-text" style="margin-top: 2px">
                                        <x-ui.icon :name="$note->icon ?? 'info'" />
                                    </span>
                                    <span>
                                        <b class="t-small" style="display: block">{{ $note->title }}</b>
                                        @if ($note->text)<span class="t-small t-muted">{{ $note->text }}</span>@endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </aside>
                @endif
            </div>
        </section>
    @endif

    @if ($page->services !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('areaDetail.svE')"
                        :title="__('areaDetail.svT', ['area' => $area->name])"
                        :text="__('areaDetail.svD')"
                    />
                </div>

                <x-area.service-list :services="$page->services" />
            </div>
        </section>
    @endif

    @if ($propertyTypes !== [])
        <section class="sec-m bg-sand">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('areaDetail.tyE')"
                        :title="__('areaDetail.tyT')"
                        :text="__('areaDetail.tyD')"
                    />
                </div>

                <div class="g g5" style="gap: 16px">
                    @foreach ($propertyTypes as $type)
                        <div class="ptype">
                            <span class="chipi"><x-ui.icon :name="$type->icon ?? 'home'" /></span>
                            <h3 class="t-h4" style="font-size: 17px">{{ $type->title }}</h3>
                            @if ($type->text)<p class="t-small t-muted">{{ $type->text }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($processSteps !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('areaDetail.psE')"
                        :title="__('areaDetail.psT')"
                        :text="__('areaDetail.psD')"
                    />
                </div>

                <x-process.timeline :steps="array_slice($processSteps, 0, 5)" />
            </div>
        </section>
    @endif

    {{-- Only the questions linked to this area. A shared set printed on every area is duplicate text. --}}
    @if ($page->faqs !== [])
        <section class="sec-m">
            <div class="wrap g g12 t-stack" style="gap: 48px">
                <div style="grid-column: span 4">
                    <span class="eyebrow">{{ __('home.faqEyebrow') }}</span>
                    <h2 class="t-h2" style="margin-top: 16px">{{ __('faqTitleS') }}</h2>
                </div>
                <x-ui.faq :items="$page->faqs" style="grid-column: 6 / span 7" />
            </div>
        </section>
    @endif

    @if ($page->nearby !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('areaDetail.nbE')"
                        :title="__('areaDetail.nbT')"
                    />
                    <a class="lnk" href="{{ lroute('areas.index') }}">
                        {{ __('allAreas') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                </div>

                <x-area.related :areas="$page->nearby" />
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
                <h2 class="t-h2">{{ __('areaDetail.qfTitle', ['area' => $area->name]) }}</h2>
                <p class="t-lead">{{ __('qfText') }}</p>
                <x-site.contact-buttons variant="quiet" />
            </div>

            <div class="card" style="grid-column: 7 / span 6; padding: 36px">
                <x-lead.form :columns="2" />
            </div>
        </div>
    </section>
</x-layouts.public>
