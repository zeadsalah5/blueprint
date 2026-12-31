{{--
    One service page.

    Every band below the hero renders only if the editor filled the block
    behind it, and the sticky sub-navigation is built from the bands that
    survived — so a link can never scroll to an empty anchor, and a half-written
    service reads as a short page rather than a broken one.
--}}
<x-layouts.public :seo="$seo" active="services">

    @php($service = $page->service)

    <section class="wrap" style="padding-block: 28px 64px">
        <x-ui.breadcrumb :items="$crumbs" />

        <div class="g g12 t-stack" style="gap: 48px; margin-top: 36px; align-items: center">
            <div style="grid-column: span 6; display: flex; flex-direction: column; gap: 24px">
                @if ($service->categoryName)
                    <a href="{{ lroute('services.index') }}#group-{{ $service->categorySlug }}"
                       class="tag tag-clay" style="align-self: flex-start">
                        <x-ui.icon name="layers" size="sm" />{{ $service->categoryName }}
                    </a>
                @endif

                <h1 class="t-h1">{{ $service->name }}</h1>

                @if ($service->summary)<p class="t-lead">{{ $service->summary }}</p>@endif

                <div class="row row-wrap m-col" style="gap: 12px">
                    <a href="#quote" class="btn btn-primary" data-event="cta_quote">
                        {{ __('ctaQuote') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                    <x-site.contact-buttons variant="quiet" />
                </div>

                @if ($page->facts !== [])
                    <dl class="g g3" style="gap: 0; margin: 12px 0 0; border-top: 1px solid var(--color-ink)">
                        @foreach ($page->facts as $fact)
                            <div style="padding: 16px 16px 0 0; display: flex; flex-direction: column; gap: 4px">
                                <dt class="t-caption t-bold t-muted">{{ $fact->label }}</dt>
                                <dd class="t-small t-bold" style="margin: 0">{{ $fact->value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>

            <div style="grid-column: 7 / span 6; position: relative">
                <x-ui.figure
                    brand="forest"
                    :image="$service->image"
                    :ratio="1.05"
                    width="596"
                    :eager="true"
                    style="height: 600px; border-radius: var(--radius-2xl)"
                />
                {{-- An empty frame belongs beside another empty frame, not on top of a photograph. --}}
                @if (! $page->detail->missing() || $service->image->missing())
                    <x-ui.figure
                        class="hide-m"
                        brand="sand"
                        :image="$page->detail"
                        :ratio="1.6"
                        width="220"
                        style="position: absolute; width: 38%; height: 220px; bottom: -32px; inset-inline-start: -32px; border: 8px solid var(--color-canvas); border-radius: var(--radius-2xl)"
                    />
                @endif
            </div>
        </div>
    </section>

    <x-ui.sub-nav
        :label="$service->name"
        :items="collect($page->sections())->map(fn ($section) => [
            'id' => $section['id'],
            'label' => __($section['key']),
        ])->all()"
    >
        <x-slot:trailing>
            <a href="#quote" class="btn btn-primary btn-sm hide-m" style="margin-inline-start: auto; height: 40px"
               data-event="cta_quote">{{ __('ctaQuote') }}</a>
        </x-slot:trailing>
    </x-ui.sub-nav>

    @if ($page->overviewParagraphs !== [] || $page->checklist !== [])
        <section class="sec-m anchor" id="overview">
            <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
                <div class="stick-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 20px">
                    {{-- The eyebrow becomes the section's heading when the
                         editor wrote no title of their own, so the page never
                         jumps from h1 straight to the h3s inside. --}}
                    @if ($page->overviewHeading)
                        <span class="eyebrow">{{ __('serviceDetail.ovE') }}</span>
                        <h2 class="t-h2">{{ $page->overviewHeading }}</h2>
                    @else
                        <h2 class="eyebrow">{{ __('serviceDetail.ovE') }}</h2>
                    @endif
                </div>

                <div style="grid-column: 6 / span 7; display: flex; flex-direction: column; gap: 32px">
                    @if ($page->overviewParagraphs !== [])
                        <div class="col" style="gap: 18px">
                            @foreach ($page->overviewParagraphs as $paragraph)
                                <p class="t-body" style="font-size: 17px; color: var(--color-stone-800)">{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if ($page->checklist !== [])
                        <div class="card" style="padding: 32px">
                            <h3 class="t-h4">{{ __('serviceDetail.recvT') }}</h3>
                            <ul class="g g2" style="gap: 12px 24px; margin-top: 18px">
                                @foreach ($page->checklist as $line)
                                    <li class="row t-small" style="gap: 10px; align-items: flex-start">
                                        <span style="color: var(--color-success); margin-top: 2px">
                                            <x-ui.icon name="check" size="sm" />
                                        </span>
                                        <span>
                                            @if ($line->serviceSlug)
                                                <a style="color: var(--color-brand); font-weight: 600; text-decoration: underline; text-underline-offset: 4px" href="{{ lroute('services.show', $line->serviceSlug) }}">{{ $line->title() }}</a>{{ $line->rest() }}
                                            @else
                                                {{ $line->text }}
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($page->showsAuditor && app(\Finishing\Pricing\Support\AuditorVisibility::class)->isPublic())
                        <div class="col" style="gap: 8px; align-items: flex-start">
                            <p class="t-body">{{ __('auditor.hD') }}</p>
                            <a class="lnk" href="{{ lroute('auditor') }}">{{ __('nAuditor') }} <x-ui.icon name="arrowL" size="sm" class="ic-flip" /></a>
                        </div>
                    @endif

                    @if ($propertyTypes !== [])
                        <div>
                            <h3 class="t-h4" style="margin-bottom: 14px">{{ __('serviceDetail.typesT') }}</h3>
                            <ul class="row row-wrap" style="gap: 8px">
                                @foreach ($propertyTypes as $type)
                                    <li class="tag tag-line" style="height: 36px; font-size: 14px">{{ $type->title }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($page->features !== [])
        <section class="sec-m bg-white anchor" id="included">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.incE')"
                        :title="__('serviceDetail.incT')"
                        :text="__('serviceDetail.incD')"
                    />
                </div>
                <x-service.feature-grid :features="$page->features" />
            </div>
        </section>
    @endif

    @if ($page->stages !== [])
        <section class="sec-m anchor" id="stages">
            <div class="wrap g g12 t-stack" style="gap: 56px; align-items: start">
                <div class="stick-col" style="grid-column: span 5; display: flex; flex-direction: column; gap: 20px">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.stE')"
                        :title="__('serviceDetail.stT')"
                    >
                        <p class="t-body">{{ __('serviceDetail.stD') }}</p>
                    </x-ui.section-heading>

                    @unless ($stagesImage->missing())
                        <div class="hide-m">
                            <x-ui.figure :image="$stagesImage" :ratio="1.42" width="484" style="height: 340px; margin-top: 12px" />
                        </div>
                    @endunless
                </div>

                <x-service.timeline :stages="$page->stages" style="grid-column: 7 / span 6" />
            </div>
        </section>
    @endif

    @if ($page->materialRows !== [])
        <section class="sec-m bg-sand anchor" id="materials">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.maE')"
                        :title="__('serviceDetail.maT')"
                        :text="__('serviceDetail.maD')"
                    />
                </div>

                <x-service.material :heads="$page->materialTiers" :rows="$page->materialRows" />

                <x-ui.note style="margin-top: 16px">{{ __('serviceDetail.mtNote') }}</x-ui.note>
            </div>
        </section>
    @endif

    @if ($page->levels !== [])
        <section class="sec-m anchor" id="levels">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.lvE')"
                        :title="__('serviceDetail.lvT')"
                        :text="__('serviceDetail.lvD')"
                    />
                </div>

                <div class="g g4" style="gap: 20px" data-level-group>
                    @foreach ($page->levels as $level)
                        <x-level.card :level="$level" :selectable="true" :selected="$loop->first" />
                    @endforeach
                </div>

                <div class="lv-picked row m-col" role="status">
                    <span>{{ __('serviceDetail.lvSel') }} <b data-level-selected>{{ $page->levels[0]->name }}</b></span>
                    <a href="#quote" class="btn btn-light btn-sm" data-event="cta_quote">
                        {{ __('serviceDetail.lvGo') }} <x-ui.icon name="arrowR" size="sm" />
                    </a>
                </div>
            </div>
        </section>
    @endif

    @if ($page->regions !== [])
        <section class="sec-m anchor" id="areas">
            <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
                <div style="grid-column: span 4; display: flex; flex-direction: column; gap: 16px">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.arE')"
                        :title="__('serviceDetail.arT', ['service' => $service->name])"
                    >
                        <p class="t-body">{{ __('serviceDetail.arD') }}</p>
                    </x-ui.section-heading>
                </div>

                <div style="grid-column: 6 / span 7; display: flex; flex-direction: column; gap: 28px">
                    @foreach ($page->regions as $region)
                        <div>
                            <h3 class="t-h4" style="padding-bottom: 12px; border-bottom: 1px solid var(--color-ink); margin-bottom: 14px">
                                {{ $region->name }}
                            </h3>
                            <ul class="row row-wrap" style="gap: 8px">
                                @foreach ($region->areas as $area)
                                    <li>
                                        <a href="{{ lroute('areas.show', $area->slug) }}"
                                           @class(['pill', 'pill-loc', 'has-page' => $area->hasLocalPage])>
                                            <x-ui.icon name="pin" size="sm" />{{ $area->name }}
                                            @if ($area->hasLocalPage)
                                                <span class="tag tag-green tag-xs">{{ __('serviceDetail.localPage') }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    <p class="row t-small t-muted" style="gap: 10px">
                        <x-ui.icon name="info" size="sm" />{{ __('serviceDetail.notListed') }}
                    </p>
                </div>
            </div>
        </section>
    @endif

    @if ($page->faqs !== [])
        <section class="sec-m bg-white anchor" id="faq">
            <div class="wrap g g12 t-stack" style="gap: 48px">
                <div style="grid-column: span 4">
                    <span class="eyebrow">{{ __('home.faqEyebrow') }}</span>
                    <h2 class="t-h2" style="margin-top: 16px">{{ __('faqTitleS') }}</h2>
                </div>
                <x-ui.faq :items="$page->faqs" style="grid-column: 6 / span 7" />
            </div>
        </section>
    @endif

    @if ($page->related !== [])
        <section class="sec-m anchor" id="related">
            <div class="wrap">
                <div class="shead">
                    <x-ui.section-heading
                        :eyebrow="__('serviceDetail.rsE')"
                        :title="__('serviceDetail.rsT')"
                        :text="__('serviceDetail.rsD', ['service' => $service->name])"
                    />
                </div>

                <x-service.carousel :services="$page->related" />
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
            <x-lead.intro />

            <div class="card" style="grid-column: 7 / span 6; padding: 36px">
                <x-lead.form :columns="2" />
            </div>
        </div>
    </section>
</x-layouts.public>
