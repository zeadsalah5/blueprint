{{--
    The projects index.

    Section order and copy follow docs/design/pages-desktop-ar/Projects.html.
    The filters are a real GET form (see x-project.filters), so the listing
    works with JavaScript off; a filtered URL is noindex with its canonical
    pointing back here, which the controller sets.
--}}
<x-layouts.public :seo="$seo" active="projects">

    <section class="wrap" style="padding-block: 28px 48px">
        <x-ui.breadcrumb :items="[['label' => __('projects.hE'), 'current' => true]]" />

        <div class="col" style="gap: 20px; margin-top: 36px; max-width: 780px">
            <span class="eyebrow">{{ __('projects.hE') }}</span>
            <h1 class="t-h1">{{ __('projects.hT') }}</h1>
            <p class="t-lead">{{ __('projects.hD') }}</p>
        </div>
    </section>

    @if ($index->featured)
        <section class="wrap" style="padding-bottom: 72px">
            <x-project.featured :project="$index->featured" />
        </section>
    @endif

    <section class="fwrap" id="gallery" aria-label="{{ __('projects.filters') }}">
        <x-project.filters :index="$index" :filters="$filters" />
    </section>

    <section class="wrap" style="padding-block: 24px 96px">
        @if ($index->isEmpty())
            <div class="empty" style="margin-top: 48px">
                <span class="chipi chipi-plain"><x-ui.icon name="search" /></span>
                <h2 class="t-h3">{{ __('projects.emptyT') }}</h2>
                <p class="t-body t-muted">{{ __('projects.emptyD') }}</p>
                <a class="btn btn-secondary" href="{{ lroute('projects.index') }}">{{ __('projects.reset') }}</a>
            </div>
        @else
            <div class="pg-grid">
                @foreach ($index->projects as $project)
                    <x-project.card :project="$project" />
                @endforeach
            </div>

            <x-ui.pagination :paginator="$index->projects" class="is-centered" style="margin-top: 64px" />
        @endif
    </section>

    <x-ui.cta-banner
        :eyebrow="__('projects.hE')"
        :title="__('projects.ctaTitle')"
        :text="__('projects.ctaText')"
    />

</x-layouts.public>
