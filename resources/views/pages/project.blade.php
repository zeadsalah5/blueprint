{{--
    One case study.

    Section order and copy follow docs/design/pages-desktop-ar/ProjectDetail.html.
    Every optional band drops when it is empty rather than printing a heading
    over nothing: a gallery stage with no photographs is shown disabled
    ("الصور قريبًا", P3States), and a project with no recorded duration simply
    has one row fewer in its facts panel.
--}}
@php use Finishing\Portfolio\Enums\ProjectStage; @endphp

<x-layouts.public :seo="$seo" active="projects">

    <section class="wrap" style="padding-block: 28px 32px">
        <x-ui.breadcrumb :items="$crumbs" />
    </section>

    <section class="pd-hero">
        <div class="pd-cover">
            <x-ui.figure
                :image="$page->cover"
                :variant="$page->placeholder"
                :ratio="2"
                :eager="true"
            />
        </div>

        <div class="wrap">
            <div class="pd-title">
                <div class="row row-wrap" style="gap: 8px">
                    <span class="badge-service tag tag-xs">{{ $page->categoryName }}</span>
                    <span class="badge-area tag tag-xs">{{ $page->areaName }}</span>
                </div>
                <h1 class="t-h1">{{ $page->title }}</h1>
                @if ($page->summary)<p class="t-lead">{{ $page->summary }}</p>@endif
            </div>
        </div>
    </section>

    <section class="sec-m">
        <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
            <div style="grid-column: span 7">
                <span class="eyebrow">{{ __('project.ovE') }}</span>
                @if ($page->summary)
                    <p class="t-body" style="margin-top: 18px; font-size: 17px">{{ $page->summary }}</p>
                @endif

                @if ($page->services !== [])
                    <h2 class="t-h4" style="margin-top: 36px">{{ __('project.servicesT') }}</h2>
                    <ul class="row row-wrap" style="gap: 8px; margin-top: 14px">
                        @foreach ($page->services as $service)
                            <li><a class="tag tag-line" href="{{ $service['url'] }}">{{ $service['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="stick-col" style="grid-column: 9 / span 4">
                <p class="eyebrow" style="margin-bottom: 14px">{{ __('project.infoT') }}</p>
                <div class="infop">
                    <dl>
                        @foreach ($page->facts as $fact)
                            <div class="r">
                                <dt>{{ $fact['key'] }}</dt>
                                <dd>{{ $fact['label'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <section class="sec-m bg-white" id="gallery">
        <div class="wrap">
            <x-ui.section-heading :eyebrow="__('project.gaE')" :title="__('project.gaT')" />

            <div class="seg gal-tabs" role="tablist" style="margin-block: 28px" data-gallery-tabs>
                @foreach (ProjectStage::cases() as $stage)
                    <button
                        type="button"
                        role="tab"
                        id="tab-{{ $stage->value }}"
                        aria-controls="panel-{{ $stage->value }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        @class(['is-on' => $loop->first])
                        @disabled(! $page->hasStage($stage))
                    >
                        {{ __($stage->labelKey()) }}
                        @unless ($page->hasStage($stage))
                            <span class="t-caption t-muted">— {{ __('project.soon') }}</span>
                        @endunless
                    </button>
                @endforeach
            </div>

            @foreach (ProjectStage::cases() as $stage)
                {{-- Not hidden in the markup: with no JavaScript the three
                     stages stack, each under its own heading, rather than two
                     of them being unreachable. The script hides the inactive
                     panels once it can also reveal them again. --}}
                <h3 class="t-h4" data-stage-heading style="margin-block: 28px 14px">{{ __($stage->labelKey()) }}</h3>
                <div
                    class="gal"
                    role="tabpanel"
                    id="panel-{{ $stage->value }}"
                    aria-labelledby="tab-{{ $stage->value }}"
                >
                    @forelse ($page->stage($stage) as $photo)
                        <figure class="gfig">
                            <button type="button" class="gimg" data-lightbox="{{ $stage->value }}" data-index="{{ $loop->index }}">
                                <x-ui.figure
                                    :image="$photo['image']"
                                    :variant="'v'.((($loop->index + 1) % 9) + 1)"
                                    :ratio="1.4"
                                    style="height: {{ $loop->first ? 460 : 300 }}px"
                                />
                                <span class="gx" aria-hidden="true"><x-ui.icon name="expand" size="sm" /></span>
                                <span class="sr">{{ __('project.open') }}</span>
                            </button>
                            @if ($photo['caption'])
                                <figcaption class="t-small t-muted" style="margin-top: 10px">{{ $photo['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @empty
                        <p class="t-body t-muted" style="grid-column: 1 / -1">{{ __('project.soon') }}</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>

    @if ($page->hasBeforeAfter())
        <section class="sec-m">
            <div class="wrap">
                <x-ui.section-heading :eyebrow="__('project.baE')" :title="__('project.baT')" />

                @php
                    $before = $page->stage(ProjectStage::Before)[0];
                    $after = $page->stage(ProjectStage::After)[0];
                @endphp

                <div class="ba" style="margin-top: 28px" data-before-after>
                    <div class="ba-a">
                        <x-ui.figure :image="$after['image']" variant="v3" :ratio="1.6" />
                    </div>
                    <div class="ba-a" data-ba-clip style="clip-path: inset(0 50% 0 0)">
                        <x-ui.figure :image="$before['image']" variant="v1" :ratio="1.6" />
                    </div>

                    <span class="ba-l" style="inset-inline-start: 16px">{{ __('project.stage.before') }}</span>
                    <span class="ba-l" style="inset-inline-end: 16px">{{ __('project.stage.after') }}</span>

                    <span class="ba-line" data-ba-line style="inset-inline-start: 50%">
                        <span class="ba-knob"><x-ui.icon name="sliders" size="sm" /></span>
                    </span>

                    <input type="range" min="0" max="100" value="50" data-ba-input
                           aria-label="{{ __('project.baT') }}">
                </div>
            </div>
        </section>
    @endif

    @if ($page->challenges || $page->solutions)
        <section class="sec-m bg-sand">
            <div class="wrap">
                <div class="chs">
                    <div class="col" style="gap: 10px">
                        <span class="eyebrow">{{ __('project.challengesT') }}</span>
                        <p class="t-body">{{ $page->challenges }}</p>
                    </div>
                    <span class="chs-a" aria-hidden="true"><x-ui.icon name="arrowL" class="ic-flip" /></span>
                    <div class="col" style="gap: 10px">
                        <span class="eyebrow">{{ __('project.solutionsT') }}</span>
                        <p class="t-body">{{ $page->solutions }}</p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($page->testimonials !== [])
        <section class="sec-m">
            <div class="wrap">
                <x-ui.section-heading :eyebrow="__('project.quotesT')" />
                <div class="g g2" style="gap: 24px; margin-top: 28px">
                    @foreach ($page->testimonials as $quote)
                        <x-testimonial.card :quote="$quote" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($page->related !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <x-ui.section-heading :eyebrow="__('projects.hE')" :title="__('project.relatedT')" />
                <div class="pg-grid" style="margin-top: 36px">
                    @foreach ($page->related as $related)
                        <x-project.card :project="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-ui.cta-banner
        :eyebrow="__('projects.hE')"
        :title="__('projects.ctaTitle')"
        :text="__('projects.ctaText')"
    />

</x-layouts.public>
